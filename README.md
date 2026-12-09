# BancLLibres

Sistema de gestió del banc de llibres per a centres d'educació secundària. Permet controlar el préstec i la devolució d'exemplars, gestionar incidències i enviar albarans per correu a les famílies.

**Entorn:** PHP 8.3 · MariaDB 10.x · XAMPP sobre Ubuntu 22.04 LTS · **Versió 4.3**

---

## Funcionalitats principals

- **Préstecs i devolucions** — assignació de lots de llibres per curs i devolució exemplar per exemplar, amb generació automàtica de PDF i enviament per correu a la família
- **Canvi d'optativa a mig curs** — retorn i nova assignació en un sol pas amb generació automàtica dels dos albarans
- **Estat "En trànsit"** — exemplars demanats però no rebuts físicament al centre
- **Gestió d'alumnes** — fitxa per alumne amb historial integrat, lot comú i optatives
- **Incidències** — registre de pèrdues i deterioraments, càrrec econòmic i control de pagaments
- **Importació XML unificada** — alta massiva d'alumnes, professors, classes, matèries i llibres des d'un únic punt (`importar.php`)
- **Substitucions de tutors** — cobertura temporal: un professor pot accedir a les classes d'un tutor absent
- **Recuperació de contrasenya** — restabliment segur per correu electrònic amb token d'1 hora
- **Log d'activitat** — registre complet de totes les accions del professorat, filtrable i exportable a CSV
- **Dos rols d'usuari** — *admin* (accés total) i *professor* (accés restringit a les seves classes i substitucions actives)
- **Tema clar/fosc** — preferència guardada per usuari a la base de dades
- **Sidebar col·lapsable** — es redueix a icones per guanyar espai; en tauleta es col·lapsa automàticament

## Tecnologies

| Component | Versió |
|---|---|
| PHP | 8.3 |
| MariaDB | 10.x (via XAMPP) |
| Bootstrap | 5.3.3 |
| Bootstrap Icons | 1.11.3 |
| PHPMailer | 6.x |
| FPDF | 1.8x |

## Instal·lació ràpida

Consulta la documentació completa a la carpeta [`docs/`](docs/):

- [`manual_installacio.pdf`](docs/manual_installacio.pdf) — instal·lació pas a pas
- [`guia_desplegament.pdf`](docs/guia_desplegament.pdf) — desplegament en producció
- [`manual_professor.pdf`](docs/manual_professor.pdf) — manual d'usuari per al professorat
- [`memoria_projecte.pdf`](docs/memoria_projecte.pdf) — memòria tècnica del projecte

**Resum:**

```bash
# 1. Clonar el repositori
cd /opt/lampp/htdocs
git clone https://github.com/oscarbravovillada/banc-llibres.git

# 2. Crear la base de dades
sudo /opt/lampp/bin/mysql -u root
# CREATE DATABASE banc_llibres CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
# CREATE USER 'banc_user'@'localhost' IDENTIFIED BY 'la_teva_contrasenya';
# GRANT ALL PRIVILEGES ON banc_llibres.* TO 'banc_user'@'localhost';

# 3. Importar l'esquema
sudo /opt/lampp/bin/mysql -u banc_user -p banc_llibres < database/schema.sql

# 4. Configurar l'aplicació
cp config/config.php.example config/config.php
nano config/config.php   # ajustar BD, SMTP i BASE_URL
```

L'usuari admin per defecte és `admin@admin.com` amb contrasenya `Admin1234!`. **Canvia-la al primer accés.**

## Actualitzar des d'una versió anterior

Si ja tens una instal·lació existent, executa els fitxers de migració en ordre:

```bash
# Des de v4.0 a v4.1
sudo /opt/lampp/bin/mysql -u banc_user -p banc_llibres < database/migration_v4.1.sql

# Des de v4.1 a v4.2
sudo /opt/lampp/bin/mysql -u banc_user -p banc_llibres < database/migration_v4.2.sql
```

## Estructura del projecte

```
BancLLibres/
├── alumnes/            fitxa alumne (+ modal nou), llista
├── classes/            gestió de classes i grups
├── exemplars/          inventari d'exemplars físics
├── incidencies/        registre d'incidències
├── llibres/            catàleg (+ modal nou)
├── materies/           matèries i assignatures
├── prestecs/           préstecs, devolucions, optatives, historial
├── admin/              utilitats d'administrador (CSV, log)
├── config/             config.php (no inclòs al repo, usa .example)
├── database/           schema.sql + migrations v4.1, v4.2
├── docs/               documentació en PDF
├── importar.php        importació XML unificada (alumnes/classes/professors/matèries/llibres)
├── usuaris.php         gestió d'usuaris (admin)
├── substitucions.php   cobertures temporals de tutors
├── log_activitat.php   historial d'accions del professorat
├── forgot_password.php recuperació de contrasenya
├── reset_password.php  restabliment de contrasenya
├── src/
│   ├── helpers/        Auth, Database, LogProfessors, MailHelper, Codis
│   └── views/          layout compartit (top, bottom, CSS)
└── vendor/             PHPMailer, FPDF
```

## Autor

Desenvolupat per **Óscar Bravo Villada** — IES PORÇONS · Curs 2025/2026
