# TLDers Web Tools

Everyday web utilities for your visitors: what is my IP, IP address lookup, and an HTTP headers checker with the full redirect chain and a security-headers grade.

**Requires:** [TLDers Core](https://github.com/tlderscom/tlders-core-wordpress).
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

## Install
Copy this folder to `wp-content/plugins/tlders-web-tools/` (the folder must be named `tlders-web-tools`), or zip it and upload it in **Plugins → Add New → Upload**. Then activate it.
