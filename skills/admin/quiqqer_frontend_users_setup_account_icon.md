---
name: quiqqer_frontend_users_setup_account_icon
description: Use when setting up a new QUIQQER project with frontend users, customer accounts, a members’ area or shop sign-in, even if the request does not mention an account icon. Also use when configuring an existing project's account icon, guest registration, login dialog, profile link or account menu shortcuts.
category: admin
---

# Set up the account icon for a QUIQQER project

The result is a working entry point in the site's navigation. Guests can sign in and, if the project offers registration, reach the right page in their language. Signed-in users see the account actions available to them.

## Find the settings that control the result

- Identify the target project, its active template and its languages. In **Project settings → User account**, inspect the existing values. With MCP, call `quiqqer_project_settings_list` with `project` and `prefix: "frontendUsers.account."`. This returns the installed keys, types, defaults and current values.
- Check whether the template renders the Frontend Users icon. In Template Presentation, **Account icon in the navigation** uses `templatePresentation.settings.accountPosition`. The values are `beforeNavAction`, `navigation` (after the navigation action) and `off`. If an existing project intentionally hides the icon, take that choice into account. For another template, check its own integration.
- Locate the active `quiqqer/frontend-users:types/profile` page in each target language and check that an ordinary frontend account can visit it. Use the actual project page and its URL. If the project needs a profile page and none exists, include it in the project setup.

## Choose the guest experience

All keys below belong to `frontendUsers.account.`. Customer accounts alone do not establish whether the site offers public self-registration. Follow the project brief and preserve existing choices where it leaves them open.

| Project requirement | Configuration and expected result |
|---|---|
| Public sign-up with standard registration pages | Keep `registrationMode=auto`. In each language, the first active, guest-accessible `types/registrationSignUp` page in tree order wins. The lookup then falls back to `types/registration`. With the default `registrationPlacement=dropdown`, the guest sees **Sign in** and **Register**. |
| A specific entry page, such as a choice between business and personal accounts | Choose `registrationMode=manual`. Use the page picker for each language. Over MCP, store its internal site link (for example, `index.php?id=17&project=shop&lang=en`) under the corresponding language code in `registrationSites`. Keep existing entries for other languages. |
| Sign-in for invited members | Use `registrationMode=hidden` when the brief calls for sign-in only. Clicking the icon opens the login dialog. Registration page access is controlled separately. |

Without a valid guest target in the current language, the icon opens the login dialog directly. If public sign-up is required in that language, check the page type, publication status and guest access. Create the missing page or select the intended entry page, then follow the link as a guest. If registration should appear **inside** that dialog, set `registrationPlacement=dialog` and choose `registrationStyle=footer` (default link) or `button`.

## Configure the account icon login dialog

Open **Project settings → User account → Account icon login dialog**. The settings below use the `frontendUsers.account.` prefix.

| Setting | How to configure it |
|---|---|
| `loginHeaderCentered` | Defaults to `true` and centers the project logo, title and introduction. Clear the checkbox to align the header to the start. An existing project with a saved value of `false` keeps that alignment until you change it. |
| `loginLogoMaxHeight` | Enter a positive whole number in pixels. The default is **64 px**. Smaller images keep their natural size. |
| `loginTitle` and `loginIntro` | Set the title and introduction for each project language. Each empty field uses its translated default. When updating a language map through MCP, preserve entries for the other languages. |

The dialog reserves space for the configured logo height and the gap between the introduction and the form as it opens. If the project has no logo, it omits the image space. To preview a change, open the account icon as a guest and choose **Sign in** if the guest menu appears.

## Choose the signed-in menu

Open **User account → Account icon → Account menu shortcuts** to see entries from installed packages. The defaults are User profile and Addresses, plus My orders when Order is installed. My open orders and OAuth Server's API Tokens are optional. Keep the shortcuts setting unset to follow package defaults. An explicitly saved selection takes precedence over future package defaults, and the string `"[]"` selects zero shortcuts.

User profile retains the saved ID `user.data` and opens the project's profile page. The global **Show "To profile" button** setting belongs to the separate ProfileBar. If an independent menu has been selected, its available entries take precedence over shortcuts. Check that menu and the signed-in user's permissions when an expected shortcut is missing.

## Apply and verify

For example, consider a new bilingual shop with public sign-up where the account icon should open the login dialog immediately. Verify a guest-accessible registration page in **both** languages. If automatic lookup already resolves both targets and the footer link is wanted, the only account setting that needs changing from the defaults is the placement. The MCP arguments for a project named `shop` would be:

```json
{
  "project": "shop",
  "settings": {
    "frontendUsers.account.registrationPlacement": "dialog"
  }
}
```

Use the actual project name with `quiqqer_project_settings_update` and send only changed keys. It accepts a map of full keys to scalar values. Language maps and shortcut lists are JSON-encoded **strings**; `loginHeaderCentered` is a boolean. Read back the saved settings. If the defaults already meet the brief, proceed directly to the frontend check.

As a guest, click the icon in each configured language. Follow the registration link and confirm its destination, or verify sign-in only for an invitation-only project. With a normal frontend account, check the profile URL, permitted shortcuts and sign-out. For template integration, independent menus, XML declarations and social login dialog sizing, see the [account icon reference](../../docs/account-icon.md).
