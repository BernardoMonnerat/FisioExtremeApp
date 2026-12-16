# Fisio Xtreme

Aplicativo do cliente e painel da clínica de fisioterapia. PHP 8.4, Laravel 13 e MySQL. É uma demonstração: as pessoas e os dados são inventados.

## Ligar em um computador novo (Linux com Podman)

```bash
podman build -t fisioxtreme-php ambiente
cp sistema/.env.example sistema/.env
# No sistema/.env: preencha DB_PASSWORD, deixe DEMO=true e escolha uma DEMO_SENHA
podman run --rm -v "$PWD/sistema":/app:z fisioxtreme-php composer install
podman run --rm -v "$PWD/sistema":/app:z fisioxtreme-php php artisan key:generate
scripts/abrir.sh
```

Endereço: http://localhost:8100. Testes: `podman exec fisio-app php artisan test`.

O roteiro de apresentação e o que falta antes de usar com clientes de verdade estão no [LEIA-ME.md](LEIA-ME.md). Regras do código: [sistema/CLAUDE.md](sistema/CLAUDE.md).

Nunca envie o arquivo `.env` nem a pasta `sistema/storage` com dados de clientes.
