# Segurança

## Relatar uma falha

**Não abra issue pública.** Use o relato privado do GitHub: aba **Security** do repositório, botão [Report a vulnerability](https://github.com/edsuuu/hourpeg/security/advisories/new).

Conte o que dá para fazer, os passos para repetir, a versão (o commit) e, se souber, a correção. Teste só em instalação sua, com dados inventados.

O projeto é mantido sem prazo de resposta garantido. O relato é lido, confirmado e corrigido antes de ser divulgado, com o crédito de quem relatou, se a pessoa quiser.

## O que mais interessa

- Um negócio ler ou mudar dado de outro.
- Adivinhar ou forjar o link de gestão de uma reserva.
- Duas reservas no mesmo horário do mesmo profissional.
- Entrar em conta alheia ou na administração da instalação.

## Versões

Só a branch `main` recebe correção.

## Ao hospedar

Siga "Hospedar" no [README](README.md): `APP_DEBUG=false`, HTTPS, `APP_KEY` guardada e `TRUSTED_PROXIES` só com os endereços do seu proxy.
