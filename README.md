# my_app

A new Flutter project.

## Getting Started

This project is a starting point for a Flutter application.

A few resources to get you started if this is your first Flutter project:

- [Learn Flutter](https://docs.flutter.dev/get-started/learn-flutter)
- [Write your first Flutter app](https://docs.flutter.dev/get-started/codelab)
- [Flutter learning resources](https://docs.flutter.dev/reference/learning-resources)

For help getting started with Flutter development, view the
[online documentation](https://docs.flutter.dev/), which offers tutorials,
samples, guidance on mobile development, and a full API reference.

## Chat answer

Short answer: it's feasible, but with real caveats. Let me check what's publicly documented about the F670's web interface before writing code.

Quick status: the Dart client is written, so I'm presenting it now and then I'll go through what's solid and what's still a guess.

**Is it feasible?** Yes, but you'll be scraping the router's web UI, not calling a documented API. I'd treat the endpoints and field names as hypotheses until someone tests on real hardware.

## What the research found

- **Newer ZTE Lua-based firmware.** The login page fetches a short-lived token from `/function_module/login_module/login_page/logintoken_lua.lua`. The browser then sends the SHA-256 of the password with that token appended, with no separator. That's what my `login()` does.
- **Older ZTE firmware (F609-style).** It uses `.gch` pages and a different flow. Wi-Fi passwords there are stored AES-256-CBC encrypted, with the key derived from the session token. If your subscribers' F670s run this style of firmware, the apply step needs encryption that my class doesn't have.
- **The F670 name covers more than one firmware family.** I couldn't find a documented F670 WLAN-write flow. Pages, field names and the token scheme vary by firmware version and by ISP-customized builds. Anything I'd claim for F670 specifically beyond the login token is inferred from sibling models.

## What the class does

- **Interface:** the rest of your app depends only on `WifiRouterApi`: `login`, `readWifi`, `updateWifi`, `logout`.
- **`ZteF670Profile`:** all the firmware-specific guesses (WLAN page path, field names, SSID instance numbers) live here. The WLAN paths and field names are the least certain parts.
- **`ZteF670Api`:**
  - It performs the token-then-hash login and handles cookies and redirects.
  - It re-logs in once if the session expires.
  - It copies the WLAN page's hidden form fields into the POST, so required fields I don't know about still get sent.
  - It validates SSID and WPA2 password rules.
  - It has a `log` callback, with passwords redacted, for capturing real traffic.
- **`FakeWifiRouterApi`:** lets you build and demo the whole UI with no router.

## Design points you'll want to handle

- **`ApplyOutcome.probablyApplied`:** changing the SSID or password restarts the radio and drops the phone's connection. The router often won't get to send a success reply, and the UI should say "reconnect with the new details" rather than treating that as an error.
- **One admin session at a time:** many ZTE routers allow only one. Always call `logout()` in a `finally`, and don't retry wrong passwords repeatedly, since lockouts are common.
- **Plain HTTP on the local network:** Android needs cleartext traffic allowed for the router IP, and iOS needs local-network permission plus an ATS exception. The phone must also be on the router's Wi-Fi, not mobile data.
- **Credentials:** store the admin login with `flutter_secure_storage`.

## How to close the verification gap

Ask a subscriber, or a colleague who has an F670, to do this:

1. Open the admin page in Chrome with DevTools, on the Network tab with "Preserve log" ticked.
2. Log in, open the Wi-Fi settings, change the SSID, and save.
3. Export a HAR file, or copy the requests as cURL.
4. Send you the login request, the WLAN page request, and the save request, with the password redacted.

Then update `ZteF670Profile`, and the small hooks (`_sessionToken`, the `IF_ERRORSTR` check) if the responses differ. You could also run the app once with `log:` enabled on a real router and send the output.

## Question for the client

The client is the ISP, so ask whether they run TR-069 (remote management). If they do, changing the Wi-Fi settings through their management server is the vendor-supported route. It would be more robust than scraping the web UI and wouldn't depend on firmware quirks or the phone being on the LAN. It would need a backend, but it avoids most of the risks above.

The code is in `zte_f670_client.dart`.