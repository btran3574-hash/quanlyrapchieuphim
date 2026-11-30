Movie demo catalog

Run from the project root after configuring the database and migrations:
  C:\xampp\php\php.exe bin\add_demo_movies.php

The importer adds only missing titles and preserves existing movies. It creates
genre links, uses local poster files and records the import in the audit log.
All imported movies are marked DangChieu for demonstration. No theatrical
release dates or showtimes are invented; create showtimes separately in admin.

demo_movies.json contains the source pages for film information and the source
URLs for the posters. Descriptions are short Vietnamese summaries for the demo.
Poster artwork belongs to its respective rights holders; source: TMDB.
Local poster paths are under images/posters/demo-*.jpg.

Demo showtimes (explicit opt-in; does not run in migrations):
  C:\xampp\php\php.exe bin\add_demo_shows.php
This fills each active catalog movie up to two future open showtimes in rooms
that are active and have usable seats. Tickets cost 100,000 VND for this demo.
The search starts tomorrow, uses 09:00/12:30/16:00/19:30 slots, finishes before
23:00 and leaves at least 15 minutes between shows in the same room. It respects
movie date windows, skips conflicts and logs every new show. Rerunning while
the future shows remain available does not add duplicates.
