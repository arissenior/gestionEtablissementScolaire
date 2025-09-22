#!/bin/bash

# Script de déploiement pour l'application de gestion scolaire

# Variables
APP_DIR="/var/www/school_management"
BACKUP_DIR="/backups/school_management"
DATE=$(date +%Y%m%d_%H%M%S)

# Fonction pour logger
log() {
    echo "[$(date +'%Y-%m-%d %H:%M:%S')] $1"
}

# Fonction pour gérer les erreurs
error_exit() {
    echo "Error: $1" >&2
    exit 1
}

# Vérification des prérequis
check_prerequisites() {
    log "Vérification des prérequis..."
    
    # Vérifier que PostgreSQL est installé
    if ! command -v psql &> /dev/null; then
        error_exit "PostgreSQL n'est pas installé"
    fi
    
    # Vérifier que PHP est installé
    if ! command -v php &> /dev/null; then
        error_exit "PHP n'est pas installé"
    fi
    
    # Vérifier que Composer est installé
    if ! command -v composer &> /dev/null; then
        error_exit "Composer n'est pas installé"
    fi
    
    log "Prérequis vérifiés avec succès"
}

# Sauvegarde de la base de données
backup_database() {
    log "Sauvegarde de la base de données..."
    
    # Charger la configuration de la base de données
    DB_CONFIG=$(php -r "include '$APP_DIR/config/database.php'; echo json_encode(['host' => \$host, 'dbname' => \$db_name, 'username' => \$username, 'password' => \$password]);")
    
    DB_HOST=$(echo $DB_CONFIG | jq -r '.host')
    DB_NAME=$(echo $DB_CONFIG | jq -r '.dbname')
    DB_USER=$(echo $DB_CONFIG | jq -r '.username')
    DB_PASS=$(echo $DB_CONFIG | jq -r '.password')
    
    # Créer le dossier de backup s'il n'existe pas
    mkdir -p $BACKUP_DIR
    
    # Exécuter la sauvegarde
    PGPASSWORD=$DB_PASS pg_dump -h $DB_HOST -U $DB_USER -F c -b -v -f "$BACKUP_DIR/backup_$DATE.dump" $DB_NAME
    
    if [ $? -eq 0 ]; then
        log "Sauvegarde de la base de données terminée: $BACKUP_DIR/backup_$DATE.dump"
    else
        error_exit "Échec de la sauvegarde de la base de données"
    fi
}

# Mise à jour de l'application
update_application() {
    log "Mise à jour de l'application..."
    
    cd $APP_DIR
    
    # Mettre à jour le code source
    git pull origin master || error_exit "Échec de la mise à jour du code source"
    
    # Installer les dépendances Composer
    composer install --no-dev --optimize-autoloader || error_exit "Échec de l'installation des dépendances Composer"
    
    # Exécuter les migrations de base de données
    php migrations/migrate.php || error_exit "Échec des migrations de base de données"
    
    # Exécuter les tests
    php vendor/bin/phpunit tests/ || error_exit "Les tests ont échoué"
    
    # Nettoyer le cache
    rm -rf cache/*
    
    # Redémarrer les services
    sudo systemctl restart apache2
    sudo systemctl restart php-fpm
    
    log "Application mise à jour avec succès"
}

# Surveillance de l'application
monitor_application() {
    log "Surveillance de l'application..."
    
    # Vérifier que Apache/Nginx est en cours d'exécution
    if ! systemctl is-active --quiet apache2; then
        error_exit "Apache n'est pas en cours d'exécution"
    fi
    
    # Vérifier que PHP-FPM est en cours d'exécution
    if ! systemctl is-active --quiet php-fpm; then
        error_exit "PHP-FPM n'est pas en cours d'exécution"
    fi
    
    # Vérifier que l'application répond
    HTTP_STATUS=$(curl -s -o /dev/null -w "%{http_code}" http://localhost/health)
    if [ "$HTTP_STATUS" != "200" ]; then
        error_exit "L'application ne répond pas correctement"
    fi
    
    log "Application surveillée avec succès"
}

# Point d'entrée principal
main() {
    log "Début du déploiement"
    
    check_prerequisites
    backup_database
    update_application
    monitor_application
    
    log "Déploiement terminé avec succès"
}

# Exécution du script
main "$@"