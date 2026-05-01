# TemosVagasBR (WordPress)

Projeto com **tema + plugin** para portal de vagas de emprego em São Paulo.

## O que está pronto
- Tema `tvbr-jobs` com visual da marca e listagem de vagas.
- Plugin `tvbr-vagas-auto` que:
  - cria o CPT `vaga`;
  - agenda importação via **WP-Cron** (a cada 30 minutos);
  - importa vagas de fonte Mock, RSS ou JSON;
  - evita duplicação por `external_id`;
  - disponibiliza tela de configuração no admin.

## Estrutura
- `wp-content/themes/tvbr-jobs`
- `wp-content/plugins/tvbr-vagas-auto`

## Instalação
1. Copie as pastas para a instalação do WordPress.
2. Ative o tema **TVBR Jobs**.
3. Ative o plugin **TemosVagasBR - Publicador Automático de Vagas**.
4. Acesse `Vagas > Automação` e configure a fonte:
   - `Mock interno` para testes;
   - `RSS` com URL de feed;
   - `JSON` com URL de endpoint que retorne um array de vagas.

## Formato JSON esperado
```json
[
  {
    "id": "123",
    "title": "Auxiliar de Logística",
    "description": "Descrição da vaga",
    "company": "Empresa X",
    "location": "São Paulo, SP",
    "apply_url": "https://empresa.com/candidatar"
  }
]
```

## Observação importante sobre WP-Cron
WP-Cron depende de tráfego no site. Em produção, recomenda-se cron real do servidor:

```bash
*/5 * * * * php /caminho-do-site/wp-cron.php >/dev/null 2>&1
```
