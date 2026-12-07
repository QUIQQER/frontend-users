# Set up the account icon and account menu

Guests can use the account icon to sign in or register. Signed-in users see their identity and the menu entries they can access.

## Enable the icon in a project

1. Check that the active template renders the Frontend Users `UserIcon`. In Template Presentation, **Account icon in the navigation** controls its visibility and its position before or after the desktop navigation action.
2. For the profile link and shortcuts, provide an active page of type `quiqqer/frontend-users:types/profile` that the account can visit in the current project language. The page can have any name in the site tree.
3. Open **Project settings → User account** to configure the guest and signed-in menus for this project.

## Sign-in and registration

**Registration at the account icon** determines where guests can register.

| Mode | Guest experience |
|---|---|
| Automatic (default) | In the current project and language, the icon looks for active, guest-accessible pages of type `types/registrationSignUp`, followed by `types/registration`. For multiple matches of the same type, the first in site-tree order wins. |
| Select page manually | Select an active, guest-accessible page for each project language. An ordinary content page can serve as the entry point, for example to choose a personal or business account. |
| Hide | The icon opens the sign-in dialog. Existing registration pages remain reachable at their own URLs. |

With a valid target, **In the dropdown** (default) shows **Sign in** and **Register**. **In the login window** opens the dialog immediately and shows **Create account** as a footer link or a prominent button. With a missing or inaccessible target, the icon opens the dialog with sign-in only.

Under **Account icon login dialog**, the logo, title and short text are centered by default. Clear the centering checkbox to align them to the start. The maximum logo height defaults to 64 pixels. Smaller images keep their natural size. The title and short text can be set for each language. An empty field uses that language's default text. Available sign-in methods come from the login control.

## Account menu shortcuts

Under **User account → Account icon → Account menu shortcuts**, each choice shows its contributing package. These packages declare the following defaults:

| Package | Selected by default | Optional |
|---|---|---|
| `quiqqer/frontend-users` | User profile, Addresses | |
| `quiqqer/order` | My orders | My open orders |
| `quiqqer/oauth-server` | | API Tokens |

**User profile** links directly to the project's profile page. Opening it displays the first profile section the account can access. **My data** remains a section within the profile. The shortcut keeps its stored ID, `user.data`, so existing selections carry over. The global **Show "To profile" button** setting controls the separate ProfileBar.

A project uses the installed packages' defaults until it saves a selection of its own. That selection takes precedence when further packages are installed. An explicitly empty selection yields no shortcuts. Direct links to profile sections also require permission for the section. During package setup, the migration carries older installation-wide account icon settings over to projects and assigns manual registration targets to the project in each site link.

### Contribute a shortcut from a package

In the contributing package's `frontend-users.xml`, add `accountshortcut` to an existing profile section. This example comes from the Frontend Users `user` category:

```xml
<settings name="address" control="\QUI\FrontendUsers\Controls\Profile\Address"
          accountshortcut="default" icon="fa fa-address-card">
    <title><locale group="quiqqer/frontend-users" var="profile.address.title"/></title>
</settings>
```

Use `default` for an initially checked entry or `optional` for an initially unchecked entry. Profile sections without a shortcut declaration are omitted from the list.

### Independent menus and extensions

If a selected independent menu has available entries, the icon displays them in their configured order. Otherwise it falls back to the project's shortcuts. Supported first-level entries include pages, URLs and Custom Events. For a **Dashboard** link, supply its URL. For a **Get help** action, leave the URL empty and put a named callback such as `SupportChat.open` in the JavaScript click field. Expose that function in the project's `custom.js`. It receives the click event. The field also accepts `SupportChat.open()` and `SupportChat.open(event)`. If the function is unavailable when the menu opens, the action is disabled.

Extensions can listen for the bubbling `quiqqer-account-menu` event and contribute entries through `event.detail.addItem(...)` or `event.detail.insertAfter(id, ...)`. Existing integrations using `load` and `$Menu.appendChild(...)` are supported. The `menuShow` event receives the UserIcon and the open menu element. The built-in sign-out action appears last and is controlled by `showLogout` in PHP or `showlogout` in JavaScript.

## Template integration

Render the account icon directly in Smarty:

```smarty
{control control="QUI\FrontendUsers\Controls\UserIcon"}
```

The equivalent call in PHP is:

```php
echo (new \QUI\FrontendUsers\Controls\UserIcon())->create();
```

In the Smarty example, `{control}` passes the template's `$Project` to the account icon. In the PHP example, `UserIcon` gets the current request's project from `QUI::getRewrite()->getProject()`. To use a specific project in PHP, pass `['Project' => $Project]` to the constructor.

Render the icon outside any shared navigation HTML cache. Its HTML includes the current session's identity and permitted menu entries.

A JavaScript-only instance created with `new UserIcon(options).inject(container)` fetches the server-rendered view once when inserted. The server selects its independent menu from the project's account settings. The first menu click uses the entries already present.

The PHP control accepts `registrationMode` (`auto`, `manual`, `hidden`), `registrationSites` (targets by language), `registrationPlacement` (`dropdown`, `dialog`), `registrationStyle` (`footer`, `button`) and `menuId`.

The optional `menuClass` adds a CSS class to the popover panel that contains the menu entries. For example, Template Presentation uses `header-bar__account-menu` to adjust the panel's distance from the header button. Use `--qui-account-trigger-size` to size the fallback trigger.

A template can reserve extra opening height for additional sign-in methods such as social login. Each variant can have its own value at the template's breakpoint. These example lengths include dialog padding:

```css
.quiqqer-account-dialog {
    --qui-account-dialog-opening-height-form: 484px;   /* Sign-in only */
    --qui-account-dialog-opening-height-footer: 526px; /* Registration link */
    --qui-account-dialog-opening-height-button: 604px; /* Registration button */
}

@media (max-width: 767px) {
    .quiqqer-account-dialog {
        --qui-account-dialog-opening-height-form: 466px;
        --qui-account-dialog-opening-height-footer: 517px;
        --qui-account-dialog-opening-height-button: 586px;
    }
}
```

The opening heights above include the original 32 px logo and 1 rem spacing below the logo and header. The dialog adjusts them before opening for the project's maximum logo height and the current header spacing. A dialog without a logo omits both the image and its bottom margin. The viewport caps the dialog height. Once the form and logo load, and when switching to password reset or back, the account dialog keeps up to 50 CSS pixels of spare height. Larger decreases shrink the dialog to fit. Additional content can make it grow.
