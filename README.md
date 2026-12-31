## The main goal

The main goal of this project is to create a simple and easy to use tool for creating spotify library playlists based on your steam account. 

## How it works

**This is actually more a training project than a real project, so it's not really working yet. 
It may be a bit overkill sometimes, because it is for challenging myself**

The program will scan your steam account for games that have a soundtrack and then search spotify for the soundtrack. 
If it finds a soundtrack it will suggest it to you, and you can choose to add it to your library or not.

## Explanation of the project structure
See ([config](CONFIG.md)) to see the doc of how run the project

Code structure is based on hexagonal/clean architecture, inspired by https://github.com/Grafikart/Grafikart.fr/
This is more of a long term goal, but it will help me to keep the code clean and organized.
It will also help me to keep the code testable and easy to maintain.
I admit this is a bit overkill for a small project like this, but it's a good opportunity to learn and practice this architecture.
- `Domain` holds the business rules, in plain PHP: what a game and an album are, and which album is the soundtrack of which game (`SoundtrackMatcher`).
- `Application` holds the use cases (`FindSoundtracksForPlayer`, `DiscoverGames`) and the ports they need (`GameLibrary`, `AlbumCatalog`, `ListeningProfiles`, `MusicLibrary`, `PlayerDirectory`).
- `Infrastructure` implements the ports with Steam and Spotify, and holds the Steam login, the migrations and the fixtures. `Infrastructure/Http` holds thin controllers that call the use cases and answer in JSON.
- `front/` holds the user interface: a React app built with Vite. It only talks to Symfony through `/api`.

The components of `front/src/components` follow Atomic Design. Each level only uses the ones before it, which Oxlint checks:

- `atoms`: the smallest pieces, such as `Button` or `Cover`
- `molecules`: a few atoms with one job, such as `Row` or `AlbumRow`
- `organisms`: whole parts of a page, such as `GameRow`. Only they and the pages call the API
- `templates`: the layout of the pages, without their content

Dependencies only point inwards, which `tests/Unit/ArchitectureTest.php` checks.
One accepted exception: `Domain/Auth/User` is both the Doctrine entity and the Symfony user.

Caddy serves both sides on https://localhost: Symfony answers `/api`, `/steam` and `/logout`, React gets the rest.
They share the same origin, so the session cookie is enough and there is no CORS to configure.

To link a Spotify account, declare `https://127.0.0.1/spotify/callback` as a redirect URI in the [Spotify dashboard](https://developer.spotify.com/dashboard), and open the app on https://127.0.0.1: Spotify refuses `localhost`.
Put `STEAM_API_KEY`, `SPOTIFY_CLIENT_ID` and `SPOTIFY_CLIENT_SECRET` in `.env.local`.

Before pushing, run the same checks as the CI:

- `docker compose exec php composer check`: code style (PHP-CS-Fixer), static analysis (PHPStan) and tests (PHPUnit)
- `docker compose exec node npm run check`: formatting (Prettier), lint (Oxlint), types and tests (Vitest)

`composer cs:fix` and `npm run format` fix the code style for you.

## steps of development (not in order)
# 1 - Initial POC
# Steam parts
- [] Create an account on the app 
- [x] can get info from steam
   - inspired by https://github.com/knojector/SteamAuthenticationBundle/tree/bde0d51d2768857f78fa0372a85f2f2b0a933024
   - Create a button that redirects to the steam login page, with the callback url being the login page of the app
- [x] can get the list of games from steam

# Spotify parts
- [x] can get the list of favorites albums/artists from spotify
- [x] check if a soundtrack is already in the library
- [x] can add a soundtrack to the library

# globals
- [ ] Don't forget to add tests!!!
- [ ] front & design improvements

# 2 - Improvement
- [x] can be logged into spotify to check if a soundtrack is already in the library
- [x] logged into spotify & reverse check if you have a game OST of a game you dont own in your steam library
- [ ] Use React for fragments
- [ ] Find and use a good library for front design (tailwind?)
- [ ] Use another API for the game part, like Epic, GOG, origin, PSN, Xbox, etc...
- [ ] Use another API for the music part, like Deezer, Apple Music, Youtube Music, etc...
- [ ] Use another API for the initial login part. Maybe keycloak,  Google, Facebook, Twitter, etc...
- [ ] Add social features, like sharing playlists, following other users, etc...
- [ ] Add a recommendation system, based on the games you play, the music you listen to, the games you own, etc...

## Question
- What should be the main way to register into the app? Using steam, or using a custom account? allow multiple id providers ?
- Should I store in the app some data based on already previous operation? Like, in a nosql db, store the list of games of a user,
and some links of soundtracks, to avoid calling the api every time? Then I could flag some soundtracks as certified or something like that.

## Docs
### Steam
https://steamcommunity.com/dev
https://developer.valvesoftware.com/wiki/Steam_Web_API#GetPlayerSummaries_.28v0001.29
TODO: Check this doc: https://partner.steamgames.com/doc/home  / https://partner.steamgames.com/doc/webapi/ISteamApps
### Spotify
https://developer.spotify.com/documentation/web-api

### Notes
- I know that some bundles already exists for steam and spotify, but I want to do it myself to learn how it works.
