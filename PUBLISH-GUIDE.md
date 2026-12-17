# easybkash: GitHub-e publish ar Packagist-e dewar guide

Package: `easybdit/easybkash` (MIT). Nam ba vendor bodlate chaile `composer.json`-er `"name"` ar README-er `composer require` line bodlan.

## A. Age check (ekbar)
1. `LICENSE`-er 3 number line-e "Copyright (c) 2026 EasyIT": apnar/company-r je nam chan sheta likhun.
2. `README.md`-te "Unofficial package" lekha ache, eta rekhe din.
3. Kono credential, `.env` ba `vendor/` folder GitHub-e jabe na. `.gitignore` e ache.

## B. GitHub-e upload
1. GitHub-e easybdit org-e notun **public** repo: nam `easybkash`. "Add README/license" tick korben na (khali repo).
2. Terminal-e:
```bash
cd /home/murad/easybkash        # ba zip khule jei folder-e rakhen
git init -b main                # (already kora ache hole lagbe na)
git add -A
git commit -m "EasyBkash 1.0.0"
git remote add origin https://github.com/easybdit/easybkash.git
git push -u origin main
git tag v1.0.0
git push origin v1.0.0
```
Push-e password-er bodle GitHub **token** ba SSH key lage (apnar 2FA ache).
3. GitHub-e Actions tab-e "tests" workflow sobuj hoyeche kina dekhun.

## C. Packagist-e dewa
1. https://packagist.org e GitHub diye login korun.
2. **Submit** e giye repo URL din: `https://github.com/easybdit/easybkash`. Check kore Submit.
3. Packagist-e package page-e "GitHub Hook" kora na thakle warning dekhabe: Packagist-er profile theke API token niye GitHub repo-r Settings, Webhooks-e boshaben (Packagist-er page-e step lekha ache), jate notun tag dile nijei update hoy.
4. Test: notun Laravel project-e `composer require easybdit/easybkash`.

## D. Notun version
```bash
# code bodlalen, tests pass korale:
vendor/bin/phpunit
git commit -am "..." && git push
git tag v1.0.1 && git push origin v1.0.1
```
CHANGELOG.md-e likhe rakhben.

## E. Amader easyradius app-e pore lagano (ekhon kora hoyni)
App ekhon nijer `BKashService` use kore. Package publish hole oi service-er HTTP ongsho package diye replace kora jabe. Eta alada PR, tokhon bolben.
