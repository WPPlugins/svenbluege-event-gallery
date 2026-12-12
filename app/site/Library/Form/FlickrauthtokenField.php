<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FlickrAccountFactory;
use Svenbluege\Component\Eventgallery\Site\Library\FlickrAccount;

defined('ABSPATH') || exit;

/**
 * The card *Private albums* of the Flickr account form (type flickrauthtoken): "Authorise on Flickr",
 * the auth token and its secret - two password inputs which never show what is stored -, once the
 * API key and the API secret of the account are saved. The button is a link to the task which asks
 * Flickr for a request token on the click; the form itself asks Flickr nothing.
 *
 * The address of the button is the platform's, with its token: the shell writes it into the
 * attribute `authoriseurl` of the field (WordPress: Admin\FlickrAccountScreens), or hands it to
 * markup() (Joomla: Administrator\Field\FlickrauthtokenField). See
 * documentation_internal/concepts/accounts.md, "The Flickr account form".
 */
final class FlickrauthtokenField extends Field
{
    protected $type = 'flickrauthtoken';

    /** The attribute of the field which holds the address of "Authorise on Flickr". */
    public const AUTHORISE_URL = 'authoriseurl';

    protected function control(): string
    {
        $id = (int) ($this->form !== null ? $this->form->getValue('id') : 0);
        $account = $id > 0 ? FlickrAccountFactory::getInstance()->getAccountById($id) : null;

        return self::markup($account, (string) $this->getAttribute(self::AUTHORISE_URL, ''), (string) $this->name, (string) $this->id);
    }

    /**
     * The control: the way to the key for an account without a saved API key and secret, else the
     * button and the two inputs.
     *
     * @param FlickrAccount|null $account      the saved account; null for a new one
     * @param string             $authoriseUrl the address of the task flickraccount.authorise with
     *                                         the token of the platform, plain
     * @param string             $name         the name of the input of the token (jform[auth_token])
     * @param string             $id           its id (jform_auth_token)
     */
    public static function markup(?FlickrAccount $account, string $authoriseUrl, string $name, string $id): string
    {
        $translator = Container::translator();

        if ($account === null || trim((string) $account->getAPIKey()) === '' || trim((string) $account->getAPISecret()) === '') {
            return '<p class="eg-form-hint mb-0" data-eg-flickr-authorise-later>' . self::escape($translator->t('COM_EVENTGALLERY_FLICKRACCOUNT_AUTHTOKEN_CLIENT_CREDENTIALS_MISSING_LABEL'), ENT_QUOTES) . '</p>';
        }

        // the token under the label of the field, the secret under a label of its own, each at
        // the full width, so a phone shows the whole token
        $secretId = str_replace('auth_token', 'auth_token_secret', $id);
        $return = [];
        $return[] = '<p class="mb-2"><a href="' . self::escape($authoriseUrl, ENT_QUOTES) . '" class="btn btn-success" data-eg-flickr-authorise>'
            . self::escape($translator->t('COM_EVENTGALLERY_FLICKR_AUTHTOKEN_BUTTON_LABEL'), ENT_QUOTES) . '</a></p>';
        $return[] = self::secretInput($name, $id, (string) $account->getAuthToken());
        $return[] = '<div class="control-label mt-3"><label for="' . self::escape($secretId, ENT_QUOTES) . '">' . self::escape($translator->t('COM_EVENTGALLERY_FLICKRACCOUNT_AUTHTOKENSECRET'), ENT_QUOTES) . '</label></div>';
        $return[] = self::secretInput(str_replace('auth_token', 'auth_token_secret', $name), $secretId, (string) $account->getAuthTokenSecret());

        return implode('', $return);
    }

    /**
     * The token and its secret stay on the server, as with SecretField: the input is empty, and a
     * line below it says that one is stored; an empty input keeps it.
     */
    private static function secretInput(string $name, string $id, string $stored): string
    {
        $isStored = trim($stored) !== '';

        return '<input type="password" class="form-control" name="' . self::escape($name, ENT_QUOTES) . '" value="" id="' . self::escape($id, ENT_QUOTES) . '" autocomplete="new-password"'
            . ($isStored ? ' aria-describedby="' . self::escape($id, ENT_QUOTES) . '-stored"' : '') . '/>'
            . ($isStored ? '<small class="form-text">' . SecretField::storedLine($id . '-stored') . '</small>' : '');
    }
}
