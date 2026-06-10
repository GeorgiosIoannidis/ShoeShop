# ShoeShop – Webprogramming project 2026

A complete shoe webshop using **PHP / MySQL / HTML / CSS / JavaScript**,
designed for **XAMPP**.
Made by Georgios Ioannidis

# Webapp Highlights



### E-mails (default password \& invoices)

Real e-mail rarely works out of the box on XAMPP, so the shop writes
every e-mail (registration with the default password, invoices) as a
nicely formatted **HTML file inside the `mails/` folder**. Just open it
in your browser to read it.



### Two-factor authentication

* After the first password change a **QR code and a secret key are
shown**.
* Scan the QR code with **Google Authenticator** (or any other TOTP
app).
* You must enter the 6-digit code once to confirm.
* From the second login on, the procedure is: e-mail → password → TOTP
code.
* The QR code is rendered as a plain image. If you have no internet connection,
you can enter the **secret key** manually in the authenticator app –
it is displayed alongside the QR code during setup.



### Coupon codes

Three codes are built in and can be tested at checkout:

|Code|Discount|
|-|-:|
|`WELCOME5`|5 %|
|`SHOE10`|10 %|
|`SUMMER15`|15 %|

### 

### Special characters (ä, ö, ü)

The whole pipeline runs on **UTF-8 / utf8mb4** – feel free to test with
last names like "Müller" or "Köhler". At least one article
("Leather Riding Boot **Größe** 36–42") contains umlauts.



Project structure
shoeshop/
├── README.md                  ← this file
├── database.sql               ← schema + 9 sample articles
├── config/
│   ├── config.php             ← session, BASE\_URL, UTF-8
│   └── database.php           ← PDO connection
├── includes/
│   ├── auth.php               ← login protection
│   ├── functions.php          ← hashing, cart helpers, shipping, discount
│   ├── mailer.php             ← e-mail (file fallback + PHPMailer)
│   ├── totp.php               ← RFC 6238 TOTP for 2FA
│   ├── header.php / footer.php
│   └── navbar.php
├── ajax/
│   ├── check\_email.php        ← e-mail existence check
│   ├── online\_users.php       ← online counter
│   ├── update\_activity.php    ← heartbeat
│   ├── cart\_count.php         ← badge update
│   ├── cart\_add.php           ← add to cart
│   └── cart\_update.php        ← change quantity / remove
├── assets/
│   ├── css/style.css
│   ├── js/shop.js             ← SHA-512, OS detection, AJAX loops
│   └── images/shoes/shoe1-9.svg
├── mails/                     ← generated e-mails (HTML files)
├── index.php                  ← sign in
├── register.php
├── forgot\_password.php  / reset\_password.php 
├── change\_password.php  / setup\_2fa.php  / verify\_2fa.php
├── home.php
├── articles.php              
├── cart.php
├── checkout.php
├── thank\_you.php
├── orders.php
└── logout.php

"# ShoeShop" 
