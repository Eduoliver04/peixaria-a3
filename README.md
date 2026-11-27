# Peixaria Mar Aberto · Trabalho A3

Sistema de gestão de peixaria em PHP + MySQL + Bootstrap 5: CRUD de 6 tabelas, login com sessão, buscas avançadas, relatório consolidado e PDFs.

## Instalação (XAMPP)

1. Copie esta pasta para `C:\xampp\htdocs\peixaria-a3`.
2. Inicie **Apache** e **MySQL** no XAMPP.
3. No phpMyAdmin (`http://localhost/phpmyadmin`) use **Importar** com `database/peixaria.sql`.
4. Se precisar, ajuste `config/config.php` (usuário/senha do MySQL e `BASE_URL`).
5. Acesse `http://localhost/peixaria-a3`.

| Perfil | E-mail | Senha |
|---|---|---|
| Administrador | admin@peixaria.com | peixaria123 |
| Operador | operador@peixaria.com | peixaria123 |

Não precisa de internet nem de Composer: Bootstrap e FPDF já estão no projeto.

## Estrutura

```
config/        configuração e conexão PDO
includes/      sessão, autenticação, funções, header/footer, classe base de PDF
categorias/    CRUD  (index.php = listar/buscar, form.php = incluir/alterar, excluir.php)
fornecedores/  CRUD
produtos/      CRUD + busca avançada (filtros.php) + listagem em PDF (pdf.php)
clientes/      CRUD
pedidos/       CRUD com itens, baixa de estoque em transação (estoque.php)
usuarios/      CRUD restrito ao administrador
relatorios/    relatório consolidado de vendas (tela e PDF)
database/      peixaria.sql (criação + carga inicial)
docs/          MER (mer.png / mer.mmd) e telas do protótipo
assets/        CSS próprio, Bootstrap 5.3.3, Bootstrap Icons
lib/fpdf/      biblioteca FPDF
```

## Requisitos atendidos

- **CRUD**: 6 módulos do domínio + usuários.
- **Banco**: 7 tabelas, 6 chaves estrangeiras, UNIQUE, CHECK, índices, carga inicial.
- **Autenticação**: `password_hash`, `session_regenerate_id`, cookie HttpOnly/SameSite, timeout de 30 min, bloqueio após 5 tentativas, token CSRF, perfis admin/operador.
- **Busca avançada**: produtos (texto, categoria, fornecedor, origem, faixa de preço, situação) e pedidos (cliente, status, pagamento, período, valor mínimo).
- **PDF**: `produtos/pdf.php` (respeita os filtros) e `relatorios/vendas_pdf.php`.
- **Relatório**: faturamento, ticket médio, vendas por categoria e por mês, top 5 clientes e produtos.
