# Deploy on Vercel with TiDB Cloud

Vercel runs the application from `Dockerfile.vercel`. It has no MySQL of its own, so the data is in TiDB Cloud, which works like MySQL. This is separate from the live site on Hostinger: neither one changes the other.

Vercel's free Hobby plan is for personal, non-commercial use. Check its terms before the department uses the site officially.

## First time

Run every command in PowerShell, in the project folder, with Docker Desktop open.

1. **Create the project.** At vercel.com, sign in with GitHub and import this repository. `vercel.json` already chooses the container build and the Singapore region. The site shows errors until step 5 is done.

2. **Create the database.** TiDB Cloud may not be in Vercel's **Storage** list, and does not need to be. Sign up at tidbcloud.com and create a free **Starter** cluster on AWS in **Singapore**. In its SQL Editor, run `CREATE DATABASE jtmk_connect;`.

3. **Build the image and make a key.**

    ```powershell
    docker build -f Dockerfile.vercel -t jtmk-vercel .
    ```

    ```powershell
    docker run --rm jtmk-vercel php artisan key:generate --show
    ```

    Keep this key. Changing it later breaks everyone's two-factor login.

4. **Fill in the settings.** Copy `.env.vercel.example` to `.env.vercel` and fill it in. The database values are under **Connect** in TiDB Cloud, and the key goes in `APP_KEY`. `APP_URL` is the address Vercel gave the project. Then add the same values in Vercel under **Settings → Environment Variables**, for Production only. Never commit `.env.vercel`.

5. **Create the tables, the basic data and the first Super Admin.**

    ```powershell
    docker run --rm --env-file .env.vercel jtmk-vercel php artisan migrate --force
    ```

    ```powershell
    docker run --rm --env-file .env.vercel jtmk-vercel php artisan db:seed --force
    ```

    ```powershell
    docker run --rm -it --env-file .env.vercel jtmk-vercel php artisan jtmk:create-super-admin
    ```

6. **Redeploy** in Vercel under **Deployments**, so it uses the new settings. Then log in and set up two-factor login.

## Updates

Pushing to `main` deploys by itself. If the change has a new file in `database/migrations`, build the image again and run the `migrate` command **before** pushing.

## Differences from the other servers

- **The container keeps no files.** Photos, documents and attachments are therefore stored in the database, in pieces. They use the storage of the TiDB cluster. Vercel also limits the size of a request, so a large upload can be refused there.
- **No queue worker or scheduler.** Nothing uses them yet. Emails are sent during the request.
- **TiDB ignores CHECK constraints by default**, so the database does not stop an attendance record from ending before it starts. The code that saves attendance must check this itself.
- **IDs can have gaps.** This is normal in TiDB.
