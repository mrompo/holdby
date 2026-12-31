## ADDED Requirements

### Requirement: RNF-11: Visitar la portada no deja rastro
La app SHALL enseñar la portada a quien no ha entrado sin guardar nada de su visita, ni en el servidor ni en su navegador.

#### Scenario: RNF-11: una visita sin cuenta a la portada no guarda sesión
- **GIVEN** alguien que no ha entrado y no tiene cookies de HoldBy
- **WHEN** abre la portada cinco veces
- **THEN** no se guarda ninguna sesión y su navegador no recibe ninguna cookie

#### Scenario: RNF-11: la portada sigue reconociendo a quien ha entrado
- **GIVEN** alguien que ha entrado
- **WHEN** abre la portada y vuelve a su página de inicio
- **THEN** la portada le ofrece «Abrir HoldBy» y su sesión sigue abierta

#### Scenario: RNF-11: después de la portada se puede entrar
- **GIVEN** alguien que llega a la portada sin cookies de HoldBy
- **WHEN** pulsa «Entrar» y escribe bien sus datos
- **THEN** entra a la primera
