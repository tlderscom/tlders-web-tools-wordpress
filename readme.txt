=== TLDers Web Tools ===
Contributors: tlders
Tags: ip address, what is my ip, http headers, redirect checker, security headers
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.0
Requires Plugins: tlders-core
Stable tag: 0.2.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Web utilities for your visitors: what is my IP, IP address lookup, and HTTP headers with the redirect chain and a security header grade.

== Description ==

* what is my IP, with IP version, browser and time zone: [tlders_my_ip]
* IP address or domain lookup: network, organisation, country, range, reverse DNS and abuse contact: [tlders_ip_lookup]
* HTTP headers: every redirect hop with timing, all response headers and a security header grade (A to F): [tlders_http_headers]
* private and reserved addresses are recognised and never looked up; lookups are rate limited per visitor

= TLDers Pro =

Everything above is free and complete. The optional TLDers Pro add-on adds:
* bulk header and redirect checks for up to 100 URLs, with CSV export
* daily redirect and header monitoring with email or webhook alerts
* extra tools: IP blocklist check, website technology detector and user agent parser

= Your data =

Deleting the plugin keeps its settings unless you tick **Delete a TLDers plugin's data when the plugin is deleted** on the TLDers dashboard first. Lookups are not stored, apart from a short cache.

= External services =

IP lookups query the RDAP service at https://rdap.org (which forwards to the regional internet registry) with the IP address the visitor enters. rdap.org privacy policy: https://about.rdap.org/ . The headers tool requests the URL the visitor enters from your server. The "what is my IP" tool uses only your own site.

== Changelog ==

= 0.2.2 =
* Filter and escape output (WordPress.org plugin review).
* Requires TLDers Core 0.4.0.

= 0.2.1 =
* Tested with WordPress 7.1. Code fixes found by Plugin Check.

= 0.2.0 =
* Free vs Pro: Pro feature declarations and hooks for TLDers Pro.
* Requires TLDers Core 0.3.0.

= 0.1.0 =
* First release.
