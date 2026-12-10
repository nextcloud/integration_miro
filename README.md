# Miro integration into Nextcloud

Miro integration lets users create boards, share board links in Talk and open boards directly from Nextcloud.

## **🛠 State of maintenance**

While there are many things that could be done to further improve this app, the app is currently maintained with **limited effort**. This means:

- The main functionality works for the majority of the use cases
- We will ensure that the app will continue to work like this for future releases and we will fix bugs that we classify as 'critical'
- We will not invest further development resources ourselves in advancing the app with new features
- We do review and enthusiastically welcome community PR's

We would be more than excited if you would like to collaborate with us. We will merge pull requests for new features and fixes. We also would love to welcome co-maintainers.

## 🔧 Configuration

### User settings

The account configuration happens in the "Connected accounts" user settings section.

A link to the "Connected accounts" user settings section will be displayed in the widget
for users who didn't configure a Miro account.

### Admin settings

There also is a "Connected accounts" **admin** settings section if you want to allow
your Nextcloud users to use OAuth to authenticate to Miro.

## Audit log

With the `admin_audit` app enabled, the following actions are written to the audit log. Tokens and secrets are never logged.

| Operation | Logged when |
| --- | --- |
| `integration_miro.account.connected` | A user connected their Miro account, through OAuth or with a personal token. |
| `integration_miro.account.disconnected` | A user disconnected their Miro account. |
| `integration_miro.admin_config.updated` | An admin changed the Miro client ID or client secret. Only the names of the changed settings are logged. |
