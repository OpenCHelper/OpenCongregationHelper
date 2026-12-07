---
name: remote-artisan
description: Runs an Artisan command on a hosted installation without shell access (Altervista, PR previews, the nightly demo) through scripts/remote_artisan.sh and the /api/artisan/execute endpoint. Use when asked to run a command, check, migrate or fix a deployed instance, or when debugging the Artisan step of a deploy workflow.
---

# Remote Artisan

Shared hosting such as Altervista has no shell. The app exposes `POST /api/artisan/execute` (`routes/api/artisan.php`,
`ArtisanCommandController`), authorized by the `X-Artisan-Token` header against the token in
`storage/framework/.artisan-token` (`EnsureArtisanToken`). `scripts/remote_artisan.sh` does the whole round trip:

1. makes a random token (unless `--token`), and uploads it through FTP to the token file (or writes it locally with
   `--local`);
2. calls the endpoint with the command and its parameters;
3. **always** removes the token file again, even when the command failed;
4. prints the output, and exits with an error when the HTTP request or the command failed.

The deploy workflows use it through `.github/actions/altervista-artisan-action`.

## Before running anything

- **Confirm with the user** the instance (its URL) and the exact command before running it: it changes a live
  installation, used by a real congregation unless it is a preview or the demo.
- Never run, without the user explicitly asking for that command on that instance, a command that deletes data or
  access: `migrate:fresh`, `migrate:reset`, `migrate:rollback`, `db:wipe`, `db:seed`, `och:post-deploy --fresh`
  (refused in production anyway), `och:recover-root --force`, `cache:clear` on a shared cache, `key:generate`,
  `passport:keys --force`.
- Prefer read-only commands to find out what is wrong first: `och:doctor`, `about`, `migrate:status`,
  `config:show app.env`, `route:list`, `schedule:list`, `queue:failed`.
- Never ask for the FTP password in the chat: the user exports it in their own shell (or it comes from the secrets of
  a workflow), and the command reads it from the variable. Never print it, nor the token.
- This needs `curl`, `jq` and `lftp`, and network access to the instance and its FTP server: in a cloud session they
  may be blocked by the network policy. Then give the user the command to run themselves.

## Usage

```shell
scripts/remote_artisan.sh \
    --base-url "https://example.altervista.org" \
    --ftp-hostname "ftp.example.altervista.org" \
    --ftp-username "$FTP_USERNAME" \
    --ftp-password "$FTP_PASSWORD" \
    -- och:doctor
```

- Everything after the command is passed to it: `-- migrate --force --no-interaction`.
- `--token-file`: the path of the token file **relative to the FTP root**. The default,
  `storage/framework/.artisan-token`, is right for an app installed in the FTP root only. For a PR preview it is
  `previews/pr-<N>/storage/framework/.artisan-token`; for an installation in a folder, `<folder>/storage/framework/.artisan-token`.
- `--local`: for a local installation (e.g. Sail) reached by URL: the token is written to this directory's
  `storage/framework/.artisan-token` instead of being uploaded, and removed on exit. No FTP options needed.
- `--verbose`: traces the request (the token is masked only on GitHub Actions: don't share verbose output).
- `test-endpoint` as the command checks that the endpoint answers, without running anything.

## Common commands

| Need | Command |
| --- | --- |
| Check the installation and what is missing | `och:doctor` |
| After uploading a new version: migrate, `och:install`, rebuild caches | `och:post-deploy` |
| Clear the caches only (one call each) | `optimize:clear`, then `filament:optimize-clear` |
| The whole post-deploy (migrate, `och:install`) without rebuilding the caches | `och:post-deploy --no-cache` |
| Root user locked out (password, 2FA, role) | `och:recover-root --force`, only when the user asks |
| Create the missing permissions, MCP keys, root user | `och:install` |

## Failures

- `401 Token not setup`: the token file was not uploaded where the app reads it: check `--token-file` against where
  the app is installed on the FTP space.
- `401 Unauthorized`: another run replaced or removed the token meanwhile (e.g. a deploy running at the same time):
  run it again once that ends.
- `404 ... is not a valid artisan command`: the command does not exist in the deployed version (or has a typo).
- `Command '...' failed with exit code N`: the command ran and failed: its output above says why.
- If the script was interrupted between the upload and the removal, a token may be left on the server: run the script
  again (it always removes it), or delete the file through FTP.
