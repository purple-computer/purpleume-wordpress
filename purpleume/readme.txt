=== purpleUMe ===
Contributors: purpleume
Tags: video, video call, webrtc, live streaming, moderation
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 0.1.0
License: Apache-2.0
License URI: https://www.apache.org/licenses/LICENSE-2.0

Video rooms on your pages, with a block or a shortcode. With moderation on, purpleUMe checks each published camera and blurs or hides what it flags.

== Description ==

Put a video room on any page with the **purpleUMe Video Room** block or the shortcode `[purpleume_room room="lobby"]`.

* **Logged-in users join.** Visitors who are not logged in see a link to the login page.
* **You choose who appears on camera.** For each role, choose camera and microphone, watch only, or cannot join. By default administrators, editors and authors publish their camera and microphone, and everyone else watches.
* **Moderation.** With moderation on (the default), purpleUMe checks each published camera. When it flags a video, the video is blurred or hidden for everyone watching, and the tile says so. On the Free plan, moderation pauses when the account uses up its monthly moderation minutes or free allowance; the tiles then say that the video is not checked (see the FAQ).
* **Mute and camera off** for everyone in the room, and a status line that says when someone was muted by the host.
* **Webhooks (optional).** purpleUMe tells your site when people join and leave and when moderation flags a video, as WordPress actions you can hook into.
* **No CDN.** The browser SDK is bundled in the plugin and loaded only on pages with a room.

The plugin needs a purpleUMe account. Calls and moderation are billed by purpleUMe; see [pricing](https://purpleume.com/pricing/). The source code is on [GitHub](https://github.com/purple-computer/purpleume-wordpress).

== Installation ==

1. Install the plugin from **Plugins → Add New Plugin** (search for purpleUMe) and activate it.
2. In the [purpleUMe dashboard](https://dashboard.purpleume.com/), create a project and an API key in it. Copy the key's secret (`pum_sk_...`); it is shown only once.
3. Go to **Settings → purpleUMe**, paste the secret and click **Save Changes**. The other settings can stay as they are.
4. Create a page, add the **purpleUMe Video Room** block (or the shortcode `[purpleume_room room="lobby"]`) and publish it.
5. Open the page logged in as two different users (one in a private window) and click **Join** in both.

Browsers allow the camera and microphone only on `https://` pages and on `localhost`.

To keep the API key secret out of the database, define it in `wp-config.php` instead of saving it in the settings. The constant wins over the setting:

`define( 'PURPLEUME_API_SECRET', 'pum_sk_...' );`

== Frequently Asked Questions ==

= Who can join a room? =

Logged-in users whose role is set to "Camera and microphone" or "Watch only" in Settings → purpleUMe. A user with several roles gets the most any of them allows. Users who watch only get a token that cannot publish, even with their own code.

= Can people join rooms that are not on my pages? =

No. The plugin gives out tokens only for room names that the site itself put on a page, signed with the site's salts. Anyone who can edit posts can put a room on a page, so check the room name in your own code if contributors must not open rooms.

= Two sites share a room. Why? =

Room names belong to the purpleUMe project. Two sites that use the same project and the same room name meet in the same room. Give each site its own project.

= Does it work with page caching? =

Yes for visitors. The signature of a room name is the same for every user, so pages with a room can be cached. The page carries a REST nonce for logged-in users, so do not serve cached pages to logged-in users (most caching plugins already skip them).

= How do I receive webhooks? =

In the purpleUMe dashboard, add a webhook endpoint with the address shown in Settings → purpleUMe (`https://example.com/wp-json/purpleume/v1/webhook`), and paste its signing secret into the settings. Every verified event fires the action `purpleume_webhook_event( $event, $user_id )`. A `moderation.flagged` event also fires `purpleume_moderation_flagged( $data, $user_id, $event )`, where `$user_id` is the WordPress user whose video was flagged. `$event` is a `PurpleumeWP\Vendor\Purpleume\WebhookEvent`.

= What happens when moderation is paused? =

On the Free plan, moderation pauses when the account uses up its monthly moderation minutes or free allowance. The tiles then say that the video is not checked, and your project's fail mode decides whether video keeps flowing. See [moderation](https://purpleume.com/docs/moderation/).

= Something does not work. Where do I look? =

Turn on `WP_DEBUG` and `WP_DEBUG_LOG` in `wp-config.php`: the plugin then writes what went wrong to the debug log. For connection problems, run the [network test](https://purpleume.com/network-test/).

== External services ==

This plugin connects to purpleUMe, a video service run by Purple Computer, Inc. Without it, the plugin does nothing.

* **When a logged-in user clicks Join or Watch**, their browser connects to purpleUMe's servers and sends the connection token from your site, the user's camera video and microphone audio (only for roles that publish), and its network addresses for the connection. The token contains the room name, the identity `wp-<user ID>`, the user's display name, what the user may do in the room, and whether moderation is on.
* **When moderation is on**, purpleUMe analyses the published video to decide whether to blur or hide it.
* **Your site** signs the tokens itself with your API key; it does not send the key to purpleUMe or to browsers.
* **Webhooks (optional):** if you add a webhook endpoint in the purpleUMe dashboard, purpleUMe sends events about your rooms (people joining and leaving, moderation results) to your site.

purpleUMe [Terms of Service](https://purpleume.com/legal/terms/), [Privacy Policy](https://purpleume.com/legal/privacy/) and [subprocessors](https://purpleume.com/legal/subprocessors/).

== Bundled libraries ==

* [purpleUMe PHP SDK](https://github.com/purple-computer/purpleume-php-sdk) (Apache-2.0), in `vendor-prefixed/`. Its namespace is moved to `PurpleumeWP\Vendor\Purpleume` with [Strauss](https://github.com/BrianHenryIE/strauss) so that it does not clash with other plugins.
* [purpleUMe browser SDK, @purpleume/rtc](https://github.com/purple-computer/purpleume-js-sdk) (Apache-2.0), in `assets/vendor/purpleume-rtc/`, not minified. Also on [npm](https://www.npmjs.com/package/@purpleume/rtc).

The plugin is licensed under the Apache License 2.0, which is compatible with version 3 of the GNU GPL.

== Screenshots ==

1. A room on a page. Logged-in users click Join; the roles that only watch see Watch.
2. The block in the editor.
3. Settings → purpleUMe: the API key, who may do what, moderation and webhooks.

== Changelog ==

= 0.1.0 =
* First release: the block and the shortcode, roles that publish or watch, moderation, mute and camera off, webhooks.
