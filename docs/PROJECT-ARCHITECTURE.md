# Radio Bau XatFrame Manager

A WordPress-managed system for creating, publishing and managing Radio Bau xatframes.

## Project status

Development branch only. The existing `main` branch and the official Radio Bau player remain untouched.

## Product modes

### Guest (no account)
- Create and publish a player without creating a WordPress account.
- Receive the public player URL and HTML embed code once at creation.
- No personal history, account dashboard, recovery or editing.
- Changes require creating a new player from scratch.
- Published guest players are not automatically deleted when their link is lost; they remain live unless moderated or removed under the site's retention policy.
- Guest ownership is represented by a random, high-entropy management secret held only by the server during creation and never exposed in public player HTML. Since guests have no recovery flow, the secret is not recoverable by the visitor.

### Registered user
- Players are associated with the authenticated WordPress user ID.
- Dashboard lists their players, creation/update dates, public URLs and HTML embed code.
- Can retrieve links and code, edit player configuration and republish to the same stable URL.
- Users can only manage their own players; administrators can manage all players.

## Architecture

- WordPress plugin: accounts, guest creation flow, validation, database records, user dashboard, admin moderation and publishing queue.
- GitHub Pages: serves generated public player pages.
- GitHub Actions: publishes validated player artifacts from a protected workflow.
- GitHub credentials/secrets stay server-side; never expose tokens or deployment secrets in browser JavaScript or public HTML.
- Each player receives an immutable internal ID and a unique public slug. Registered edits update the same slug; guest changes create a new player.

## Security and privacy requirements

- Guest and registered modes must be clearly distinguished before creation.
- Guest warning must explain no history/recovery/editing and require explicit confirmation.
- Validate and sanitize all user input; escape output.
- Use WordPress nonces, capability checks, rate limits and strict ownership checks.
- Never put GitHub credentials, private API keys, or management secrets in public player code.
- Do not let a public slug or player ID alone authorize edits.
- Keep an audit trail for administrator actions and publishing failures.
- Do not delete guest player artifacts merely because a visitor lost their URL.

## Languages

Português, Română and English.

## Deployment boundaries

- Work on `development` only until reviewed and tested.
- Do not modify the existing `main/index.html` generator or the separately hosted official Radio Bau xatframe as part of this project.
- No production deployment until the WordPress plugin, publishing workflow and generated player are tested end-to-end.
