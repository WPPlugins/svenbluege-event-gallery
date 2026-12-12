<script setup lang="ts">
import {computed, onBeforeUnmount, onMounted, PropType, ref, watch} from "vue";
import {UploaderI18n} from "../types/I18n";
import {GooglePickerUrls} from "../types/GooglePickerUrls";
import {MediaItem, MediaType, VideoProcessingStatus} from "../types/GooglePhotosTypes";
import PagingBar from "./PagingBar.vue";
import GoogleAccountSelector from "./GoogleAccountSelector.vue";
import QRCode from "./QRCode.vue";
import {sprintf} from "../../../js/Sprintf.js";

/**
 * The Google Photos source of the upload screen: a picker session, the items
 * the person selected in Google Photos, and one click which hands them all to
 * the upload queue.
 *
 * Nothing but the thumbnails is fetched here. Every selected item goes to the
 * queue as a descriptor with a `prepare(signal)`, and the queue fetches the
 * bytes when the row's turn comes - so a selection of 40 photos is one blob in
 * memory at a time and not 40 before the first byte is uploaded.
 */
const props = defineProps({
    i18n: {
        type: Object as PropType<UploaderI18n>,
        required: true
    },
    googlePickerUrls: {
        type: Object as PropType<GooglePickerUrls>,
        required: true
    },
    /** the form token of the page: every picker task of the backend asks for it in the URL */
    csrfToken: {
        type: String,
        default: ''
    },
    maxImageSize: Number
})

const emit = defineEmits(['add-files'])

const session = ref(null)
const responseError = ref(null)
const imagesData = ref({mediaItems: [], pageSize: 5})
const currentPageNumber = ref(0)
// true once the selection went to the queue: the same click must not queue it twice
const queued = ref(false)
const doDownloadResizedImage = ref( 0)
doDownloadResizedImage.value = JSON.parse(localStorage.getItem('eg-fileupload-dodownloadresizedimages'))
watch(doDownloadResizedImage, (newVal: boolean) => {
    localStorage.setItem('eg-fileupload-dodownloadresizedimages', JSON.stringify(newVal))
})
const pagingData = computed(() => {
    if (!imagesData.value.mediaItems) return

    const pageSize = imagesData.value.pageSize
    const pagesCount = Math.ceil(imagesData.value.mediaItems.length / pageSize)
    const currentPageContent = imagesData.value.mediaItems.slice(currentPageNumber.value*pageSize, (currentPageNumber.value+1)*pageSize)

    // load the missing thumbnails
    currentPageContent.forEach((mediaItem: MediaItem) => {
        if (!mediaItem.imageBlobThumbnailReqested) {
            mediaItem.imageBlobThumbnailReqested = true
            if (mediaItem.type === MediaType.photo || mediaItem.type === MediaType.video) {
                getImage(mediaItem).then((blob) => {
                    mediaItem.imageBlobThumbnail = URL.createObjectURL(blob)
                }).catch(() => {
                    // a thumbnail which does not come keeps the placeholder; the
                    // file itself is asked for again by the queue
                })
            }
        }
    })

    return  {
        pagesCount,
        currentPage: currentPageNumber.value,
        mediaItems: currentPageContent
    }
})

let mounted = false;
// the poll keeps asking Google every five seconds; once the component is gone
// nothing may touch its state or schedule the next question
let unmounted = false
let pollTimeout: any = null

onMounted(() => {
    gameLoop(false)
    mounted = true
})

onBeforeUnmount(() => {
    unmounted = true
    clearTimeout(pollTimeout)
})

function goToPage(index: bigint) {
    currentPageNumber.value = index
}

/** the account a request is for: part of the address from the moment it is made */
function addGoogleAccountToUrl(url: string): string {
    return url + '&id=' + activeGoogleAccount.value
}

/**
 * The form token, which every picker task checks in the URL - the account list as
 * well. Added when the request goes out and not when its address is made: Resume
 * renews the token, and a queued item is fetched when its turn comes.
 */
function withToken(url: string): string {
    return props.csrfToken ? url + '&' + encodeURIComponent(props.csrfToken) + '=1' : url
}

const failed = (response: Response) => new Error('HTTP ' + response.status)

/** a rejected fetch or an error page, from whichever call: one sentence, and only to a component which is still there */
const unreachable = () => {
    if (unmounted) return
    responseError.value = props.i18n.COM_EVENTGALLERY_EVENT_UPLOAD_GOOGLE_ERROR
}

const gameLoop = async (doNewSession: boolean) => {
    if (activeGoogleAccount.value === null) return
    responseError.value = null
    session.value = null
    // a new session or another account is a new selection
    queued.value = false
    imagesData.value = {mediaItems: [], pageSize: 5}
    clearTimeout(pollTimeout)

    try {
        const url = addGoogleAccountToUrl(doNewSession ? props.googlePickerUrls.googlePickerUrlNewSession : props.googlePickerUrls.googlePickerUrlGetSession);
        const response = await fetch(withToken(url), {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
            }
        });
        if (!response.ok) throw failed(response)

        const responseData = await response.json();
        if (unmounted) return

        if (responseData["error"]) {
            responseError.value = responseData.error
            return
        }

        session.value = responseData

        if (responseData.mediaItemsSet) {
            await listImages()
            return
        }
    } catch (e) {
        // a rejected fetch or an answer which is no session: say so instead of
        // polling for a session which is not there
        unreachable()
        return
    }
    pollForImages()
}

const pollForImages = () => {
    clearTimeout(pollTimeout)
    pollTimeout = setTimeout(() => {
        fetch(withToken(addGoogleAccountToUrl(props.googlePickerUrls.googlePickerUrlGetSession)))
            .then((response) => {
                if (!response.ok) throw failed(response)
                return response.json()
            })
            .then((responseData) => {
                if (unmounted) return
                session.value = responseData
                if (responseData.mediaItemsSet) {
                    return listImages()
                }
                pollForImages()
            })
            .catch(unreachable)
    }, 5000) // default to poll every 5 seconds
}

/**
 * One POST for the bytes of a media item, in the size Google is asked for.
 * The address is a parameter and not read when the request goes out: a
 * `prepare()` of the queue may run minutes after the click, and the active
 * account may be another one by then. The token, on the other hand, is the one
 * of the moment the request goes out.
 */
const fetchMedia = async (url: string, baseUrl: string, signal?: AbortSignal): Promise<Blob> => {
    const init: RequestInit = {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'
        },
        body: new URLSearchParams({baseUrl}).toString()
    }
    if (signal) init.signal = signal

    const response = await fetch(withToken(url), init)
    if (!response.ok) throw failed(response)
    return response.blob()
}

/** the thumbnail of the grid, 128px, fetched right away */
const getImage = (mediaItem: MediaItem, sizeParams: string = "=w128-h128") =>
    fetchMedia(addGoogleAccountToUrl(props.googlePickerUrls.googlePickerUrlGetImage), mediaItem.mediaFile.baseUrl + sizeParams)

const listImages = () => {
    return fetch(withToken(addGoogleAccountToUrl(props.googlePickerUrls.googlePickerUrlGetImages)))
        .then((response) => {
            if (!response.ok) throw failed(response)
            return response.json()
        })
        .then((responseData) => {
            imagesData.value = responseData
        })
}

const startNewSession = () => {
    gameLoop(true)
}

let activeGoogleAccount = ref(null)
const setActiveGoogleAccount = async (accountId: bigint) => {
    if (accountId !== activeGoogleAccount.value) {
        activeGoogleAccount.value = accountId
        if (mounted) {
            await gameLoop(false)
        }
    }
}

/**
 * A descriptor the queue can fetch: the size and the address are decided now,
 * with the click, and the bytes come when the queue asks.
 */
const fetchable = (mediaItem: MediaItem, sizeParams: string) => {
    const filename = mediaItem.mediaFile.filename
    const mimeType = mediaItem.mediaFile.mimeType
    const url = addGoogleAccountToUrl(props.googlePickerUrls.googlePickerUrlGetImage)
    const baseUrl = mediaItem.mediaFile.baseUrl + sizeParams

    return {
        name: filename,
        type: mimeType,
        source: 'google',
        doResize: false,
        key: 'google:' + mediaItem.id,
        prepare: async (signal: AbortSignal) => {
            const blob = await fetchMedia(url, baseUrl, signal)
            // Google answers a photo it cannot deliver with nothing rather than an error
            if (blob.size === 0) throw new Error('empty')
            return new File([blob], filename, {type: mimeType})
        }
    }
}

const describeItem = (mediaItem: MediaItem) => {
    const filename = mediaItem.mediaFile.filename

    if (mediaItem.type === MediaType.photo) {
        // .value, not the ref: a ref is always truthy, so the checkbox had no
        // effect and every photo was fetched resized
        const sizeParams = doDownloadResizedImage.value ? `=w${props.maxImageSize}-h${props.maxImageSize}` : '=d'
        return fetchable(mediaItem, sizeParams)
    }
    if (mediaItem.type === MediaType.video) {
        if (mediaItem.mediaFile.mediaFileMetadata.videoMetadata.processingStatus === VideoProcessingStatus.READY) {
            return fetchable(mediaItem, '=dv')
        }
        // Google is still processing it; the row says so instead of dropping it in silence
        return {name: filename, reject: 'reject-google-video'}
    }
    return {name: filename, reject: 'reject-google-type'}
}

/** the whole selection at once, in the order of Google's list */
const addSelectedFilesToUpload = () => {
    if (queued.value) return
    queued.value = true
    emit('add-files', imagesData.value.mediaItems.map(describeItem))
}

</script>

<template>
    <div>
        <label for="dodownloadresizedimages">{{i18n.COM_EVENTGALLERY_EVENT_UPLOAD_DO_DOWNLOAD_RESIZED_IMAGES_LABEL}}:</label>
        <input type="checkbox"
id="dodownloadresizedimages"
name="dodownloadresizedimages"
v-model="doDownloadResizedImage"/>
    </div>
    <div class="google-photos-toolbar">
        <button v-if="activeGoogleAccount" class="btn btn-warning" @click="startNewSession()">{{ i18n.COM_EVENTGALLERY_EVENT_UPLOAD_GOOGLE_PHOTOS_START_NEW_SELECTION }}</button>
        <GoogleAccountSelector v-if="imagesData.mediaItems.length === 0"
                               :i18n="i18n"
                               :google-picker-url-get-accounts="withToken(googlePickerUrls.googlePickerUrlGetAccounts)"
                               :google-picker-url-manage-accounts="googlePickerUrls.googlePickerUrlManageAccounts"
                               @setActiveGoogleAccount="setActiveGoogleAccount"/>
    </div>
    <template v-if="activeGoogleAccount">
        <div v-if="!session && !responseError">{{ i18n.COM_EVENTGALLERY_EVENT_UPLOAD_GOOGLE_PHOTOS_LOADING_SESSION }}</div>
        <template v-else>
            <div v-if="imagesData.mediaItems.length === 0">

                <div v-if="responseError" class="alert alert-danger error" role="alert" data-eg-upload-google-error>{{ responseError }}</div>

                <div v-else class="google-photos-picker-urls">
                    <h1>{{i18n.COM_EVENTGALLERY_EVENT_UPLOAD_GOOGLE_PHOTOS_PICKER_HEADLINE}}</h1>

                    <p v-if="session?.pollingConfig">{{sprintf(i18n.COM_EVENTGALLERY_EVENT_UPLOAD_GOOGLE_PHOTOS_PICKER_SESSION_RUNTIME, Math.round(parseInt(session.pollingConfig.timeoutIn)))}}</p>

                    <div v-if="session?.pickerUri" class="links">
                        <a target="_blank" class="" :href="session.pickerUri">{{ i18n.COM_EVENTGALLERY_EVENT_UPLOAD_GOOGLE_PHOTOS_PICKER_LINK_DESC }}</a>
                        <a target="_blank" class="" :href="session.pickerUri">
                            <QRCode :text="session.pickerUri" :alt="i18n.COM_EVENTGALLERY_EVENT_UPLOAD_GOOGLE_PHOTOS_PICKER_LINK_DESC"/>
                        </a>
                    </div>

                    <div class="">
                        <p class="">{{ i18n.COM_EVENTGALLERY_EVENT_UPLOAD_GOOGLE_PHOTOS_PICKER_RELOAD_DESC }}</p>
                    </div>
                </div>
            </div>
            <div v-if="imagesData.mediaItems.length > 0" id="google-picker-result">
                <h3>{{sprintf(i18n.COM_EVENTGALLERY_EVENT_UPLOAD_GOOGLE_PHOTOS_PICKER_SELECTED_IMAGES_DESC, imagesData.mediaItems.length)}}</h3>

                <!-- the grid goes once the selection is in the queue: the list below the tabs shows every file from here on -->
                <template v-if="!queued">
                    <PagingBar :pagingData="pagingData" @goToPage="goToPage"/>

                    <div class="image-container">
                        <div v-for="value in pagingData?.mediaItems" :key="value.id" :value="value.id">
                            <img :src="value.imageBlobThumbnail || 'data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw=='" :alt="value.mediaFile.filename"/>
                        </div>
                    </div>

                    <PagingBar :pagingData="pagingData" @goToPage="goToPage"/>
                </template>

                <button class="btn btn-primary" :disabled="queued" data-eg-upload-google-add @click="addSelectedFilesToUpload">{{ queued ? i18n.COM_EVENTGALLERY_EVENT_UPLOAD_GOOGLE_QUEUED : sprintf(i18n.COM_EVENTGALLERY_EVENT_UPLOAD_GOOGLE_PHOTOS_PICKER_UPLOAD_BUTTON_LABEL, imagesData.mediaItems.length)}}</button>
            </div>
        </template>
    </template>
</template>

<style scoped lang="less">
    a {
        cursor: pointer;
    }

    .google-photos-toolbar {
        display: flex;
        margin-bottom: 20px;
    }

    .google-photos-picker-urls {
        h1,p {
            text-align: center;
        }
    }

    .links {
        display: flex;
        align-items: baseline;
        justify-content: space-evenly;
    }

    .image-container {
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        justify-content: space-between;

        div {
            height: 128px;
            width: 128px;
            margin: 10px;
        }
        img {
            border-radius: 5px;
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
    }
</style>
