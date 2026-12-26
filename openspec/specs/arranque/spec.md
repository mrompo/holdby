# arranque Specification

## Purpose

Evita que HoldBy se ponga en marcha a medio configurar y falle más tarde delante de alguien.

## Requirements

### Requirement: RNF-06: Variables obligatorias
La app SHALL negarse a arrancar si falta una variable de entorno obligatoria y decir cuáles faltan.

#### Scenario: RNF-06: la app no arranca si falta una variable
- **GIVEN** una instalación en la que falta una variable obligatoria
- **WHEN** se intenta arrancar la app
- **THEN** no arranca y el error nombra la variable que falta

#### Scenario: RNF-06: dice todas las variables que faltan
- **GIVEN** una instalación en la que faltan varias variables obligatorias
- **WHEN** se comprueba la configuración
- **THEN** el error las nombra todas, no solo la primera

#### Scenario: RNF-06: todas las variables obligatorias están en .env.example
- **GIVEN** la lista de variables obligatorias
- **WHEN** se compara con `.env.example`
- **THEN** no falta ninguna
