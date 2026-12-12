# Cineteca

Open cineteca.php in a modern browser with JavaScript enabled. This optional Italian view uses the existing database and site configuration. Apply the UTF-8 changes first. Keep the same server access restrictions as index.php, including the JSON endpoints. Verify visibility and review settings before enabling public access.

The catalogue loads owned title metadata once. Filtering and sorting run locally. Details load on demand. Check covers, actors, reviews, audio, subtitles and links between box sets and their visible contents. Missing portraits use initials. Browser preferences persist locally. The classic interface remains available for administration.

Test large collections and Safari on a physical iPad before deployment.

When hideowned is enabled the catalogue is empty and direct detail requests return HTTP 404. The same visibility conditions apply to box-set links, adult content and separate collections.
