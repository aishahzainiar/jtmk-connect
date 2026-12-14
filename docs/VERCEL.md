# Deploy on Vercel with TiDB Cloud

Vercel runs the application from `Dockerfile.vercel`. It has no MySQL of its own, so the data is in TiDB Cloud, which works like MySQL. This is separate from the live site on Hostinger: neither one changes the other.

Vercel's free Hobby plan is for personal, non-commercial use. Check its terms before the department uses the site officially.

## First time

Run every command in PowerShell, in the project folder. Docker is not needed on the PC: Vercel builds the image itself.

1. **Create the database.** Sign up at tidbcloud.com and create a free **Starter** cluster on AWS in **Singapore**. In its SQL Editor, run `CREATE DATABASE jtmk_connect;`.

2. **Make the settings file**, with a new `APP_KEY` in it. Keep this key: changing it later breaks everyone's two-factor login.

    ```powershell
    .\jtmk vercel init
    ```

    Open `.env.vercel` and fill in the `DB_` values from **Connect** in TiDB Cloud. The username includes the prefix in front of the dot, and the password is shown only once. The `MAIL_` values are needed for invitations and password resets; for a trial without a mail server, set `MAIL_MAILER=log`: no email then reaches anyone, and its text goes to Vercel's logs. Write no quotes around values. Never commit this file.

3. **Create the project.** At vercel.com, sign in with the GitHub account that owns this repository and import it. `vercel.json` already chooses the container build and the Singapore region. Before pressing **Deploy**, paste the contents of `.env.vercel` under **Environment Variables**.

    `APP_URL` is the address Vercel gives the project, without a slash at the end. If it differs from what you guessed, correct it in `.env.vercel` and under **Settings → Environment Variables**, then redeploy.

4. **Create the tables, the basic data and the first Super Admin.**

    ```powershell
    .\jtmk vercel migrate --force
    ```

    ```powershell
    .\jtmk vercel db:seed --force
    ```

    ```powershell
    .\jtmk vercel jtmk:create-super-admin
    ```

    Each command first shows which database it uses.

5. Open the site, log in and set up two-factor login.

## Updates

Pushing to `main` deploys by itself. If the change has a new file in `database/migrations`, run `.\jtmk vercel migrate --force` **before** pushing.

On the Hobby plan, Vercel only deploys commits whose author is the owner of the Vercel account. Its rules are unclear for other authors in a public repository. If a deployment is blocked for that reason, the Vercel account must belong to the person who makes the commits, or be on a paid plan.

## Differences from the other servers

- **The container keeps no files.** Photos, documents and attachments are therefore stored in the database, in pieces. They use the storage of the TiDB cluster. Vercel also limits a request to about 4.5 MB, so a larger upload is refused there, even though the form allows more.
- **No queue worker or scheduler.** Nothing uses them yet. Emails are sent during the request.
- **TiDB ignores CHECK constraints by default**, so the database does not stop an attendance record from ending before it starts. The code that saves attendance must check this itself.
- **IDs can have gaps.** This is normal in TiDB.
