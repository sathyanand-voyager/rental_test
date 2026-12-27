# Speed check, 27 December 2026

Lab test on one computer with a simulated slow connection (150 ms delay, 1.6 Mbit/s, 4x slower processor). This is not a measurement of real users.

| Check | Target | Result |
|---|---|---|
| Server response (TTFB) | under 0.8 s | about 0.15 s, mostly the simulated delay |
| Main content shown (LCP) | under 2.5 s | about 0.6 s |
| Response to clicks (INP) | under 200 ms | 40 ms or less on the two screens tried |
| Page jumping (CLS) | under 0.1 | 0 (was 0.12 on New booking) |
| Files cached | yes | Apache settings tested; nginx file not tested |
| Compression | yes | Apache settings tested; nginx file not tested |
| Blocking files | few | one 8 KB stylesheet and one small theme script |
| HTTP/2 or HTTP/3 | on | NOT set up: this is a setting on your web server |

Score: 6 out of 10 until HTTP/2 is confirmed on the live server.

## Server setup
- Apache 2.4: `public/.htaccess` works when the site allows it (`AllowOverride All`). Turn on mod_headers and mod_brotli or mod_deflate. HTTP/2: enable mod_http2 and add `Protocols h2 http/1.1` to the HTTPS site.
- nginx: copy the lines in `deploy/nginx-performance.conf` into the site.
- Screens with private data stay `Cache-Control: no-store` on purpose.
