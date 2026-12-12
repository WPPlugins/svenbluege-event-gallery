<script setup lang="ts">
import {onMounted, ref} from "vue";

const props = defineProps(['googlePickerUrlGetAccounts', 'googlePickerUrlManageAccounts', 'i18n'])
const emit = defineEmits(['setActiveGoogleAccount'])
const activeGoogleAccount = ref(0)
const googleAccounts = ref([])
// the sentence shown when the accounts cannot be loaded; '' while they can
const loadError = ref('')

function changeGoogleAccount() {
    localStorage.setItem('eg-fileupload-googlephotosaccount-id', activeGoogleAccount.value)
    emit('setActiveGoogleAccount',activeGoogleAccount.value)
}

onMounted(async () => {
    try {
        const response = await fetch(props.googlePickerUrlGetAccounts)
        if (!response.ok) throw new Error('HTTP ' + response.status)
        googleAccounts.value = await response.json()
    } catch (ignored) {
        // a rejected fetch or an error page: without this the screen said "no
        // account yet" and sent the person to connect one which is there
        loadError.value = props.i18n.COM_EVENTGALLERY_EVENT_UPLOAD_GOOGLE_ERROR
        return
    }
    // a site which has not connected an account yet: the template says so, and
    // there is nothing to pick. Without this, the line below read the id of an
    // account which is not there and threw on the way to that message.
    if (googleAccounts.value.length === 0) {
        return
    }

    const oldid = parseInt(localStorage.getItem('eg-fileupload-googlephotosaccount-id'));
    if (googleAccounts.value.some( account => account.id == oldid)) {
        activeGoogleAccount.value = oldid
    } else {
        activeGoogleAccount.value = googleAccounts.value[0].id
    }
    changeGoogleAccount()
})

</script>

<template>
  <select
    v-if="googleAccounts.length > 0"
    v-model="activeGoogleAccount"
    class="form-select"
    @change="changeGoogleAccount"
  >
    <option v-for="value in googleAccounts" :key="value.id" :value="value.id">
      {{ value.name }}
    </option>
  </select>
  <div v-else-if="loadError" class="alert alert-danger" role="alert" data-eg-upload-google-error>{{ loadError }}</div>
  <p v-else>
    {{ i18n.COM_EVENTGALLERY_EVENT_UPLOAD_NO_GOOGLE_ACCOUNTS }} <a :href="googlePickerUrlManageAccounts">{{ i18n.COM_EVENTGALLERY_EVENT_UPLOAD_MANAGE_GOOGLE_ACCOUNTS }}</a>
  </p>
</template>

<style scoped lang="less">
    p {
        margin: 20px;
    }
</style>
