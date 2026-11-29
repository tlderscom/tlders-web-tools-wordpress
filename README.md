# TLDers Web Tools

Everyday web utilities for your visitors: what is my IP, IP address lookup, and an HTTP headers checker with the full redirect chain and a security-headers grade.

**Requires:** [TLDers Core](https://github.com/tlderscom/tlders-core-wordpress) **0.3.0 or newer**.
**Requirements:** WordPress 6.5+, PHP 8.0+.

## Tools
- **What is my IP:** shows the visitor's public IP and version (IPv4/IPv6), plus their browser, platform and time zone. The IP is fetched through an uncached API call, so pages served from a cache never show someone else's address.
- **IP address lookup:** network name, organisation, country, range and CIDR, abuse contact, registration date and reverse DNS, from the regional internet registries via RDAP. Domain names are resolved to their IP first. Private and reserved addresses are explained without any lookup.
- **HTTP headers and redirects:**
  - **Redirect chain:** every hop with its status code and timing. Relative redirects are resolved, and loops and chains longer than 10 hops are detected.
  - **Headers:** the final response headers. Servers that refuse HEAD requests are retried with GET.
  - **Security grade (A–F):** for HSTS, Content-Security-Policy, clickjacking protection (X-Frame-Options or CSP `frame-ancestors`), X-Content-Type-Options, Referrer-Policy and Permissions-Policy, each with a one-line explanation. It also warns when the `Server` or `X-Powered-By` headers reveal version numbers.

URLs are fetched with WordPress's safe HTTP API, so visitors can't use the tool to probe your server's private network. All tools are rate-limited per visitor (15 per minute by default).

## Shortcodes
| Shortcode | Tool |
|---|---|
| `[tlders_my_ip]` | What is my IP |
| `[tlders_ip_lookup]` | IP address lookup |
| `[tlders_http_headers]` | HTTP headers, redirects and security grade |

Also available as blocks with [TLDers Blocks](https://github.com/tlderscom/tlders-blocks-wordpress).

## Free and Pro
Everything above is free and complete. [TLDers Pro](https://tlders.com/) adds:
- **Bulk checks:** paste up to 100 URLs in **TLDers → Web Tools** to see each final status, redirect hops, final URL and security grade, then export CSV.
- **Monitoring:** a daily check of chosen URLs; an email or webhook alert when the final status, final URL, number of redirects or security grade changes.
- **Extra tools:** `[tlders_ip_blocklist]` checks an IP against public DNS blocklists, `[tlders_tech_detect]` names the CMS, server, CDN and libraries a site uses, `[tlders_user_agent]` explains a user agent string.

**Hooks** (version 0.2.0):
- `tlders_ip_blocklist_html`, `tlders_tech_detect_html` and `tlders_user_agent_html` fill the Pro shortcodes, which output nothing without Pro.

## Your data
Settings are removed on uninstall only if you choose to delete data. See `uninstall.php`.

## Install
Copy this folder to `wp-content/plugins/tlders-web-tools/` (the folder must be named `tlders-web-tools`), or zip it and upload it in **Plugins → Add New → Upload**. Then activate it.
