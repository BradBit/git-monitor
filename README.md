# Git Repository Analytics Tool

Ein Docker-basiertes PHP-Tool zur Analyse von Git-Repositories mit Visualisierung von Contributor-Aktivitäten,
Branch-Status und Commit-Statistiken.

## Features

- Repository-Management mit Unterstützung für private Repos (Access Token/SSH)
- Automatische Branch-Status-Erkennung (Active/Sleeping/Inactive)
- Contributor-Statistiken und Aktivitätsverlauf
- Interaktive Charts mit Chart.js
- Clean Architecture mit Repository Pattern
- Twig Template Engine

## Technologie-Stack

- PHP 8.4
- Slim Framework 4 mit PHP-DI
- MySQL 8.0
- Twig 3.0
- Chart.js
- Docker & Docker Compose
- Bootstrap 5

## Installation

1. Repository klonen:

```bash
git clone <repository-url>
cd git-monitor
```

2. Environment-Datei erstellen:

```bash
cp .env.example .env
```

3. Docker Container bauen und starten:

```bash
make build
make up
```

4. Composer Dependencies installieren:

```bash
make composer
```

5. Datenbank initialisieren:

```bash
make migrate
```

6. Browser öffnen:

```
http://localhost:8080
```

## Verwendung

### Repository hinzufügen

1. Navigiere zu "Repositories" im Menü
2. Klicke auf "+ Repository hinzufügen"
3. Gib Name und Git-URL ein
4. Optional: Access Token für private Repos

### Repository synchronisieren

- Klicke auf den "Sync" Button bei einem Repository
- Der Sync-Prozess lädt alle Branches und Commits

### Dashboard

- Zeigt Branch-Status-Übersicht
- Aktivitätsverlauf (Tag/Woche/Monat)
- Top Contributors
- Repository-Aktivität

## Makefile Commands

```bash
make help      # Zeigt alle verfügbaren Commands
make build     # Baut Docker Container
make up        # Startet alle Services
make down      # Stoppt alle Services
make logs      # Zeigt Container Logs
make shell     # Öffnet PHP Container Shell
make db-shell  # Öffnet MySQL Shell
make composer  # Führt composer install aus
make migrate   # Führt Datenbank-Migration aus
```

## Architektur

Das Projekt folgt Clean Architecture Prinzipien:

- **Domain Layer**: Entities, ValueObjects, Repository Interfaces
- **Application Layer**: Services, Use Cases
- **Infrastructure Layer**: Datenbankzugriff, Git-Integration
- **Presentation Layer**: Controller, Twig Templates

## Sicherheit

- Prepared Statements gegen SQL Injection
- XSS-Protection durch Twig Auto-Escaping
- Access Tokens werden verschlüsselt gespeichert
- Git-Commands mit `escapeshellarg()`

## Lizenz

MIT