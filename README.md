# Comment demarrer le projet : 

## Prerequis :
- php : 
    ```sudo apt install php```

- extensions php : 
    ```sudo apt install php-``` ....

- sqlite3 :
    ```sudo apt install sqlite3```


- Installer composer : 
```sudo apt install composer ```

- Se placer dans le dossier principal :
    - Installer les dependances de flight
    ```composer install```

- Activer les drivers sqlite de php :
    - Decommenter les lignes 
        ;extensions=pdo_sqlite
        ;sqlite3

## Base et donees test

- Inserer les donees de test:
    - seed ...

## Lancement : 
- Lancer l'application:
```composer start```