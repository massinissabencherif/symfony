# Déploiement sur le VPS (sous-domaine)

Déploiement de HoopSeat sur `hoopseat.sitedetestdemassinissabencherif.com`, en
conteneurs Docker isolés, à côté du projet `pa4` déjà présent sur le VPS — sans
toucher à sa configuration.

Architecture : Nginx (natif, déjà en place) reste le seul à écouter sur 80/443
et route par nom de domaine ; HoopSeat tourne dans ses propres conteneurs sur
des ports internes (8030/8031) non exposés à l'extérieur.

## 1. DNS (chez OVH)

Manager OVH → domaine → Zone DNS → Ajouter une entrée :

- Type : `A`
- Sous-domaine : `hoopseat`
- Cible : l'IP publique du VPS (la même que celle utilisée par `pa4`)

Ne touche à aucun enregistrement existant. Propagation en général en quelques
minutes à quelques heures.

## 2. Récupérer le projet sur le VPS

```bash
cd ~
git clone <url-du-repo-hoopseat> hoopseat
cd hoopseat
```

## 3. Configurer les secrets de prod

```bash
cp .env.prod.local.dist .env.prod.local
nano .env.prod.local   # remplir APP_SECRET, mots de passe, MAILER_DSN, MERCURE_JWT_SECRET...
```

Générer des valeurs aléatoires solides :

```bash
openssl rand -hex 16   # pour APP_SECRET et MERCURE_JWT_SECRET
openssl rand -hex 12   # pour POSTGRES_PASSWORD
```

Pour `MAILER_DSN`, il faut un vrai relais SMTP (Mailpit n'existe qu'en local) :
Brevo, Resend, ou le SMTP fourni par l'hébergeur du domaine.

## 4. Construire et démarrer les conteneurs

```bash
docker compose -f compose.prod.yaml build
docker compose -f compose.prod.yaml up -d
docker compose -f compose.prod.yaml ps
```

Vérifie qu'aucun port ne rentre en conflit avec les conteneurs `pa4-*` déjà
actifs :

```bash
docker ps --format 'table {{.Names}}\t{{.Ports}}'
```

## 5. Migrations et fixtures

```bash
docker compose -f compose.prod.yaml exec app php bin/console doctrine:migrations:migrate -n
docker compose -f compose.prod.yaml exec app php bin/console doctrine:fixtures:load -n
```

## 6. Nginx (sur l'hôte, PAS dans un conteneur)

```bash
sudo cp deploy/hoopseat.conf /etc/nginx/sites-available/hoopseat.conf
sudo ln -s /etc/nginx/sites-available/hoopseat.conf /etc/nginx/sites-enabled/hoopseat.conf
sudo nginx -t                     # doit afficher "syntax is ok" / "test is successful"
sudo systemctl reload nginx       # jamais "restart" : reload ne coupe pas les autres sites
```

Si `nginx -t` échoue : ne pas reload, corriger le fichier `hoopseat.conf`
uniquement. Le site `pa4` continue de tourner sur l'ancienne config tant que
le reload n'a pas réussi.

## 7. HTTPS

```bash
sudo certbot --nginx -d hoopseat.sitedetestdemassinissabencherif.com
```

Certbot modifie uniquement `hoopseat.conf` (ajout du bloc 443 + redirection
HTTP→HTTPS) et ne touche à aucun autre certificat existant.

## 8. Vérification

- `https://hoopseat.sitedetestdemassinissabencherif.com` charge la page d'accueil
- Connexion avec un compte de test (voir README, section « Comptes de test »)
- Réservation d'une place → le compteur de places restantes se met à jour en
  direct sur une 2ᵉ fenêtre (Mercure) et un email de billet arrive (vérifier
  chez le vrai destinataire, plus de Mailpit en prod)
- `docker compose -f compose.prod.yaml logs -f messenger-worker` ne montre pas
  d'erreurs répétées

## 9. Mises à jour ultérieures

```bash
cd ~/hoopseat
git pull
docker compose -f compose.prod.yaml build
docker compose -f compose.prod.yaml up -d
docker compose -f compose.prod.yaml exec app php bin/console doctrine:migrations:migrate -n
```
