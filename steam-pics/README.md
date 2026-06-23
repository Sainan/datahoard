# steam-pics

A collection of Steam changelists (historic appinfo) for the period of 2025-09-21 .. 2026-04-22 with some gaps in-between.

---

In an attempt to provide a more open alternative to SteamDB, I began collecting Steam PICS changelists. I thought Git was a good way to track changes because that is what it was made for but I did run into some issues "at scale":

- There were several times I had to manually intervene and fix an inconsistent state.
- [The Gitea mirror](<https://gitea.com/Sainan/steam-pics>) apparently failed to repack or GC, resulting in it claiming this to be a 133 GiB repository.

The provided .torrent here accounts for 5.38 GiB while consisting of all the same objects as on the Gitea mirror.
