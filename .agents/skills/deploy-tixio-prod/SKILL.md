---
name: deploy-tixio-prod
description: >-
  Use when the user asks to deploy changes to the live production server
  (tixio.eu on Websupport) or provides a new temporary Websupport SSH port.
  Saves/reuses the 60-minute SSH port in ~/.ssh/config and runs deploy/deploy.sh.
---

# Nasadenie na živý server (`tixio.eu`)

## 1. Správa dočasného SSH portu (Websupport, platnosť 60 min)
- Keď používateľ pošle nový SSH host/user/port (napr. `shell.r6.websupport.sk`,
  port na 60 min), **okamžite** ho zapíš/aktualizuj lokálne do `~/.ssh/config`
  pod aliasom `tixio-prod` spolu s komentárom s časom zápisu:

```sshconfig
# Websupport r6 (tixio.eu) — port platí 60 min od YYYY-MM-DD HH:MM
Host tixio-prod shell.r6.websupport.sk
    HostName shell.r6.websupport.sk
    User <user>
    Port <port>
```

- Nikdy neukladaj prihlasovacie údaje ani dočasné porty do repozitára.

## 2. Postup nasadenia
1. Over `git status` — ak sú necommitnuté zmeny určené na nasadenie, commitni
   ich (pre-commit hook spustí Pint a pri zmene v `ui/` aj build `ui/dist`)
   a pushni na `origin/main`.
2. Skontroluj `~/.ssh/config`, či existuje alias `tixio-prod` a kedy bol port
   zapísaný (ak je starší než ~60 minút alebo pripojenie zlyhá, vyžiadaj si od
   používateľa nový port).
3. Spusti nasadenie na serveri cez `bash` (skript nemá `+x`):
   ```powershell
   ssh -o BatchMode=yes -o StrictHostKeyChecking=accept-new tixio-prod "cd ~/tixio.eu/web && bash deploy/deploy.sh"
   ```
4. Over vo výstupe, že prebehol `git pull`, `composer install`, `migrate`,
   `config:cache`/`route:cache` a na konci `Application is now live.`
