# ProductionYear regression

Use a disposable test database with strict SQL mode. These files contain three synthetic profiles.
Import valid.xml, then import invalid.xml incrementally. The second year changes from 2024 to 20245.
Expect a warning, three profiles and the previous year 2024 for TEST00000002.
On a fresh database import invalid.xml alone. Expect an empty year for that profile and 2023 for the final profile.
A complete rebuild may discard previous years. Do not run these tests against an existing collection.
