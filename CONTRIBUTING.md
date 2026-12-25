# Como contribuir

Obrigado por ajudar. Comece pelas [primeiras tarefas](docs/primeiras-tarefas.md) ou abra uma issue contando o que quer mudar, antes de um trabalho grande.

## Preparar

Siga "Instalar na sua máquina" no [README](README.md). Depois, confira que a base está verde:

```bash
composer test
vendor/bin/pint --test
```

## Fazer a mudança

- Trabalhe numa branch (`feat/nome-curto` ou `fix/nome-curto`), nunca direto na `main`.
- Commit em uma linha, no formato `tipo: descrição curta` (`fix: horário não repete no dia da mudança de relógio`). Commits pequenos, um assunto por vez.
- Código em inglês. Texto que a pessoa lê na tela, documentos e comentários em português do Brasil.
- O menor código que resolve. Sem dependência nova quando algumas linhas bastam.
- Mudou comportamento? Entra um teste que falha sem a mudança.
- Dados de um negócio nunca podem aparecer para outro. Componente Livewire novo precisa de teste em `tests/Feature/Isolation/`; `CompletenessTest` reprova quando falta.
- Mudou tela? Rode os roteiros de `qa/` (veja "Desenvolvimento" no README), abra as imagens em 375, 768 e 1440 px e confira teclado, contraste e movimento reduzido.
- Nunca ponha em arquivo, print ou commit dado real de pessoa ou de negócio, senha, chave ou caminho da sua máquina. Use `example.com` e nomes inventados.

As decisões do projeto estão em [docs/decisoes.md](docs/decisoes.md) e a estrutura em [docs/arquitetura.md](docs/arquitetura.md).

## Enviar

Abra o pull request preenchendo o modelo: o que mudou, como você conferiu e o que ficou sem testar. O CI precisa passar.

Ao contribuir, você concorda em licenciar o seu trabalho sob a [licença MIT](LICENSE) e em seguir o [código de conduta](CODE_OF_CONDUCT.md).
