# Návod na nasazení dotazníku na CloudPanel (PHP 8.4)

Tento návod popisuje kompletní postup nasazení projektu na server spravovaný pomocí **CloudPanelu** s **PHP 8.4** a databází **MySQL / MariaDB**.

---

## Struktura projektu

```text
aswdotaznicek/
├── config/
│   ├── config.example.php   # Šablona konfigurace (zkopíruje se na config.php)
│   └── questions.php        # Definice otázek dotazníku
├── database/
│   └── schema.sql           # SQL tabulky (responses, response_answers)
├── public/                  # Veřejný kořen webu (Root Directory v CloudPanelu)
│   ├── index.php            # Samotný dotazník
│   ├── results.php          # Přehled výsledků a CSV export (chráněno heslem)
│   └── assets/              # CSS a JS
└── src/                     # PHP třídy (mimo veřejný přístup)
```

> **Důležité:** Veřejně přístupná má být pouze složka `public/`. Složky `config/`, `src/` a `database/` leží o úroveň výše, aby se k nim nikdo nedostal z prohlížeče.

---

## 1. Vytvoření webu v CloudPanelu

1. Přihlas se do administrace **CloudPanelu**.
2. Přejdi do sekce **Sites** a klikni na **+ Add Site**.
3. Zvol **Create a PHP Site**.
4. Vyplň údaje:
   - **Domain Name**: např. `dotaznik.tvojedomena.cz` (musí mít nastavený DNS A/AAAA záznam na IP tvého serveru)
   - **Site User** / **Site User Password**: ponech výchozí nebo si uprav
   - **PHP Version**: vyber **8.4**
5. Klikni na **Create**.

---

## 2. Nahrání souborů na server

Soubory nahraj do kořenové složky webu v CloudPanelu: `/home/<site-user>/htdocs/<tvoje-domena>/` (nahraď `<site-user>` a `<tvoje-domena>` podle tvého webu).

### Varianta A: Přes SSH / Git (doporučeno)
Přihlas se přes SSH jako uživatel daného webu (nebo jako `root`, pak na konci srovnej oprávnění):

```bash
cd /home/<site-user>/htdocs/<tvoje-domena>
# Pokud máš projekt v Gitu:
git clone <URL_TVEHO_REPOZITARE> .
```

### Varianta B: Přes File Manager v CloudPanelu nebo SFTP
1. V CloudPanelu otevři svůj web -> **File Manager** (nebo se připoj přes SFTP jako `<site-user>`).
2. Smaž případný výchozí soubor `index.php`, který CloudPanel vytvořil.
3. Nahraj obsah složky projektu tak, aby `public/`, `src/`, `config/` a `database/` byly přímo v `/home/<site-user>/htdocs/<tvoje-domena>/`.

*(Pokud jsi soubory nahrával pod uživatelem `root`, nastav správného vlastníka:)*
```bash
chown -R <site-user>:<site-user> /home/<site-user>/htdocs/<tvoje-domena>
```

---

## 3. Nastavení Root Directory na `public`

CloudPanel standardně směřuje doménu do složky `htdocs/<tvoje-domena>`. Protože tento projekt má vstupní body v `public/`, je potřeba toto nastavení upravit:

1. V CloudPanelu otevři svůj web (**Sites** -> `<tvoje-domena>`).
2. Přejdi na záložku **Settings**.
3. Pole **Root Directory** změň z:
   ```text
   /home/<site-user>/htdocs/<tvoje-domena>
   ```
   na:
   ```text
   /home/<site-user>/htdocs/<tvoje-domena>/public
   ```
4. Klikni na **Save**.

> CloudPanel používá **Nginx + PHP-FPM**. Projekt nepoužívá `.htaccess` ani vlastní rewrite pravidla, takže funguje rovnou s výchozí Nginx konfigurací CloudPanelu.

---

## 4. Vytvoření databáze a import tabulek

1. V CloudPanelu u svého webu otevři záložku **Databases**.
2. Klikni na **+ Add Database** a vyplň:
   - **Database Name**: např. `dotaznik_db`
   - **Database User Name**: např. `dotaznik_user`
   - **Database User Password**: vygeneruj silné heslo a ulož si ho
3. Klikni na **Create**.

### Import SQL schématu (`database/schema.sql`)

**Možnost A – přes phpMyAdmin v CloudPanelu:**
1. Na záložce **Databases** klikni u nově vytvořené databáze na **Manage** (otevře se phpMyAdmin).
2. Vyber v levém menu svou databázi.
3. Přejdi na záložku **Import**, vyber soubor `database/schema.sql` ze svého počítače a potvrď **Import**.

**Možnost B – přes SSH:**
```bash
mysql -u dotaznik_user -p dotaznik_db < /home/<site-user>/htdocs/<tvoje-domena>/database/schema.sql
```

Po importu musí v databázi existovat dvě tabulky: `responses` a `response_answers`.

---

## 5. Konfigurace aplikace (`config/config.php`)

1. Zkopíruj konfigurační šablonu:
   ```bash
   cd /home/<site-user>/htdocs/<tvoje-domena>
   cp config/config.example.php config/config.php
   ```
2. Vygeneruj hash hesla pro stránku s výsledky (`results.php`):
   ```bash
   php -r "echo password_hash('TVOJE_SILNE_HESLO', PASSWORD_DEFAULT) . PHP_EOL;"
   ```
   *(Pokud máš v CLI nastavenou jinou výchozí verzi PHP, použij `php8.4 -r ...`.)*
3. Otevři `config/config.php` (v SSH přes `nano config/config.php` nebo v CloudPanel File Manageru) a vyplň:
   - `app.ip_salt`: libovolný dlouhý náhodný řetězec (slouží k jednosměrnému hashování IP adresy)
   - `db.host`: `127.0.0.1`
   - `db.name`, `db.user`, `db.password`: údaje z kroku 4
   - `admin.password_hash`: hash vygenerovaný výše (pokud zůstane prázdný `''`, stránka `/results.php` zůstane z bezpečnostních důvodů uzamčena)

---

## 6. Zapnutí HTTPS (Let's Encrypt SSL)

1. V CloudPanelu u svého webu otevři záložku **SSL/TLS**.
2. Klikni na **Actions** -> **New Let's Encrypt Certificate**.
3. Potvrď doménu a klikni na **Create and Install**.

Po zapnutí HTTPS budou session cookies automaticky označeny příznakem `Secure` a odesílání formuláře bude šifrované.

---

## 7. Ověření funkčnosti

1. Otevři v prohlížeči `https://<tvoje-domena>/`.
2. Vyplň testovací otázky a klikni na **Odeslat odpovědi**.
3. Měla by se zobrazit děkovná stránka.
4. Otevři `https://<tvoje-domena>/results.php`, přihlas se svým heslem a zkontroluj, že se odpověď zobrazila v přehledu a funguje i tlačítko **Stáhnout CSV**.

---

## Úprava otázek dotazníku

Všechny otázky jsou definované v souboru `config/questions.php`. Můžeš je libovolně přidávat, mazat nebo upravovat. Podporované typy otázek jsou:
- `radio` – výběr jedné možnosti
- `checkbox` – výběr více možností
- `select` – rozbalovací seznam
- `scale` – číselná škála (např. 1–5 nebo 1–10)
- `text` – krátká otevřená odpověď
- `textarea` – dlouhá otevřená odpověď

> **Tip:** Každá otázka musí mít unikátní `key` (např. `ux_rating`). Pokud později změníš `key` existující otázky, starší odpovědi v databázi zůstanou pod původním klíčem.

---

## Řešení problémů

- **Hláška „Aplikace není nakonfigurována“**: Zkontroluj, že existuje soubor `config/config.php` (ne jen `config.example.php`).
- **Chyba uložení do databáze**: Ověř `db.name`, `db.user`, `db.password` a `db.host` (`127.0.0.1`). Pro zjištění přesné chyby můžeš v `config/config.php` dočasně nastavit `'debug' => true` (po vyřešení vrať na `false`).
- **404 / nefunkční CSS (`assets/style.css`)**: Zkontroluj v CloudPanelu, že **Root Directory** končí na `/public`.
- **Logy chyb**: V CloudPanelu najdeš chyby PHP i Nginxu na záložce **Logs**.
