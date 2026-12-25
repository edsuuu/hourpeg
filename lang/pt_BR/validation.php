<?php

declare(strict_types=1);

/*
 * Só as regras usadas no projeto. Regra nova pede linha nova aqui: sem ela, a mensagem sai em inglês.
 */
return [
    'after' => 'Em ":attribute", escolha algo depois de :date.',
    'after_or_equal' => 'Em ":attribute", escolha :date ou depois.',
    'array' => 'Confira o que foi escolhido em ":attribute".',
    'before' => 'Em ":attribute", escolha algo antes de :date.',
    'before_or_equal' => 'Em ":attribute", escolha :date ou antes.',
    'between' => [
        'numeric' => 'Em ":attribute", use um valor de :min a :max.',
        'string' => 'Em ":attribute", use de :min a :max caracteres.',
    ],
    'boolean' => 'Em ":attribute", responda sim ou não.',
    'confirmed' => 'A repetição de ":attribute" ficou diferente.',
    'current_password' => 'Senha incorreta.',
    'date' => 'Em ":attribute", informe uma data que exista.',
    'date_format' => 'Em ":attribute", confira o formato.',
    'decimal' => 'Em ":attribute", use até duas casas depois da vírgula.',
    'distinct' => 'Há um valor repetido em ":attribute".',
    'email' => 'Informe um e-mail completo, como nome@exemplo.com.',
    'exists' => 'A opção escolhida em ":attribute" não existe mais.',
    'image' => 'Em ":attribute", envie uma imagem.',
    'in' => 'Escolha uma das opções de ":attribute".',
    'integer' => 'Em ":attribute", use um número inteiro.',
    'max' => [
        'array' => 'Em ":attribute", escolha no máximo :max.',
        'file' => 'O arquivo de ":attribute" passa de :max KB.',
        'numeric' => 'Em ":attribute", o maior valor aceito é :max.',
        'string' => 'Em ":attribute", use no máximo :max caracteres.',
    ],
    'mimes' => 'Em ":attribute", envie um destes tipos: :values.',
    'min' => [
        'array' => 'Em ":attribute", escolha pelo menos :min.',
        'numeric' => 'Em ":attribute", o menor valor aceito é :min.',
        'string' => 'Em ":attribute", use pelo menos :min caracteres.',
    ],
    'multiple_of' => 'Em ":attribute", use um múltiplo de :value.',
    'not_in' => 'Esse valor de ":attribute" não pode ser usado.',
    'numeric' => 'Em ":attribute", use só números.',
    'regex' => 'Confira o formato de ":attribute".',
    'required' => 'Preencha ":attribute".',
    'required_with' => 'Preencha ":attribute" também.',
    'same' => 'Os campos ":attribute" e ":other" ficaram diferentes.',
    'size' => [
        'string' => 'Em ":attribute", use :size caracteres.',
    ],
    'string' => 'Em ":attribute", use texto.',
    'timezone' => 'Escolha um fuso da lista.',
    'unique' => 'Já existe um cadastro com esse valor em ":attribute".',
    'uploaded' => 'O arquivo de ":attribute" não chegou. Envie de novo.',
    'url' => 'Em ":attribute", cole o endereço completo, começando com https://.',
];
