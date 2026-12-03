# Sistema de Revenda - VORTEX TV

## 📋 Visão Geral

Sistema completo de gerenciamento de revendedores para o painel VORTEX TV, permitindo criar uma hierarquia de **Revendas Master** e **Sub-Revendas**, cada uma com seu próprio painel de controle e sistema de créditos.

## 🎯 Funcionalidades Principais

### Para Administradores

- ✅ Criar Revendas Master e Revendas normais
- ✅ Gerenciar créditos de cada revendedor
- ✅ Visualizar estatísticas completas
- ✅ Bloquear/desbloquear revendedores
- ✅ Visualizar hierarquia de sub-revendas
- ✅ Histórico completo de transações de créditos

### Para Revendas Master

- ✅ Criar seus próprios usuários finais
- ✅ Criar sub-revendas
- ✅ Gerenciar sub-revendas criadas
- ✅ Dashboard com estatísticas
- ✅ Painel exclusivo separado do admin

### Para Revendas Normais

- ✅ Criar usuários finais
- ✅ Gerenciar seus usuários
- ✅ Dashboard com estatísticas
- ✅ Visualizar créditos disponíveis

## 📊 Planos Disponíveis

### Revendas Normais
| Plano      | Créditos |
|------------|----------|
| Iniciante  | 10       |
| Bronze     | 20       |
| Prata      | 50       |
| Ouro       | 100      |

### Revendas Master
| Plano          | Créditos |
|----------------|----------|
| Master Bronze  | 250      |
| Master Prata   | 500      |
| Master Ouro    | 1.000    |

## 🔐 Acessos

### Painel Administrativo
- **URL:** `/index.php` ou `/login.php`
- **Função:** Gerenciar todo o sistema, incluindo revendedores

### Painel de Revenda
- **URL:** `/reseller_login.php`
- **Função:** Revendedores gerenciam seus usuários e sub-revendas

## 🗄️ Estrutura do Banco de Dados

### Tabela `resellers`
Armazena informações dos revendedores.

**Campos principais:**
- `id` - ID único
- `parent_id` - ID do revendedor pai (NULL para Master)
- `username` - Nome de usuário para login
- `password_hash` - Senha criptografada
- `display_name` - Nome completo
- `email` - E-mail (opcional)
- `phone` - Telefone (opcional)
- `plan` - Plano contratado
- `is_master` - Se é Revenda Master (1) ou normal (0)
- `credits_total` - Total de créditos
- `credits_used` - Créditos já utilizados
- `blocked` - Se está bloqueado (1) ou ativo (0)

### Tabela `reseller_credits_log`
Histórico de todas as transações de créditos.

**Tipos de ação:**
- `initial` - Créditos iniciais do plano
- `add` - Adição de créditos pelo admin
- `remove` - Remoção de créditos pelo admin
- `consume` - Consumo ao criar usuário
- `release` - Liberação ao excluir usuário

### Tabela `reseller_users`
Vínculo entre revendedores e usuários criados.

## 🚀 Como Usar

### 1. Criar um Revendedor (Admin)

1. Acesse o painel administrativo
2. Clique em "Revenda" no menu lateral
3. Clique em "Novo Revendedor"
4. Preencha os dados:
   - Nome completo
   - Usuário (login)
   - Senha
   - E-mail e telefone (opcionais)
   - Selecione o plano
5. Clique em "Criar Revendedor"

### 2. Criar Sub-Revenda (Revenda Master)

**Pelo Admin:**
1. Acesse "Revenda" no menu
2. Localize a Revenda Master
3. Clique em "+ Sub"
4. Preencha os dados (apenas planos normais disponíveis)

**Pelo Painel da Revenda Master:**
1. Faça login em `/reseller_login.php`
2. Acesse "Criar Sub-Revenda"
3. Preencha os dados
4. Os planos Master não aparecem para sub-revendas

### 3. Gerenciar Créditos (Admin)

1. Acesse "Revenda" > "Editar" ou "Ver"
2. Na seção "Gerenciar Créditos":
   - **Adicionar:** insira quantidade e clique em "Adicionar"
   - **Remover:** insira quantidade e clique em "Remover"
3. Todo histórico fica registrado

### 4. Criar Usuários (Revendedor)

1. Faça login no painel de revenda
2. Clique em "Criar Usuário"
3. Preencha:
   - Nome do cliente
   - Usuário
   - Senha
   - Servidor
4. Cada criação consome 1 crédito
5. Ao excluir um usuário, o crédito é devolvido

## 📱 Hierarquia e Permissões

```
Administrador (Acesso total)
    │
    ├── Revenda Master
    │   ├── Criar usuários finais
    │   ├── Criar sub-revendas
    │   └── Gerenciar sub-revendas
    │
    └── Revenda Normal
        └── Criar usuários finais
```

## 🔄 Fluxo de Créditos

1. **Criação:** Admin cria revendedor com plano → Créditos iniciais atribuídos
2. **Consumo:** Revendedor cria usuário → 1 crédito consumido
3. **Liberação:** Revendedor exclui usuário → 1 crédito devolvido
4. **Adição:** Admin adiciona créditos → Total aumenta
5. **Remoção:** Admin remove créditos → Total diminui

## ⚠️ Regras e Validações

### Criação de Usuários
- ✅ Requer ao menos 1 crédito disponível
- ✅ Usuário deve ser único no sistema
- ✅ Senha mínima de 6 caracteres
- ✅ Usuário vinculado automaticamente ao revendedor

### Exclusão de Revendedores
- ❌ Não pode ter usuários vinculados
- ❌ Não pode ter sub-revendas (se Master)
- ✅ Histórico de créditos mantido no banco

### Sub-Revendas
- ✅ Apenas Revenda Master pode criar
- ✅ Sub-revendas não podem ser Master
- ✅ Sub-revendas não podem criar sub-revendas

## 📈 Estatísticas Disponíveis

### Dashboard do Revendedor
- Total de usuários criados
- Usuários ativos nos últimos 5 minutos
- Número de sub-revendas (se Master)
- Taxa de uso de créditos (%)
- Créditos totais, usados e disponíveis

### Painel Admin
- Total de Revendas Master
- Total de Sub-Revendas
- Créditos distribuídos no sistema
- Créditos utilizados no sistema
- Visualização hierárquica completa

## 🔧 Arquivos do Sistema

### Backend (PHP)
- `/lib/resellers.php` - Biblioteca principal do sistema
- `/lib/resellers_page.php` - Página admin de gerenciamento
- `/reseller_login.php` - Login de revendedores
- `/reseller_panel.php` - Painel exclusivo de revendedores
- `/reseller_logout.php` - Logout de revendedores

### Integração
- `/index.php` - Integrado com menu e ações
- `/lib/bootstrap.php` - Menu atualizado
- `/lib/customization.php` - Ícones SVG adicionados

## 🎨 Interface

- Design consistente com o painel VORTEX TV
- Responsivo e adaptado para mobile
- Ícones SVG customizados
- Cores e estilos seguindo o padrão do sistema

## 🔒 Segurança

- ✅ Senhas criptografadas com `password_hash()`
- ✅ Proteção CSRF em todos os formulários
- ✅ Validação de permissões em cada ação
- ✅ Rate limiting no login
- ✅ Sessões seguras e timeout
- ✅ Auditoria completa de ações

## 📝 Auditoria

Todas as ações são registradas na tabela `logs`:
- `reseller_created` - Revendedor criado
- `reseller_updated` - Revendedor atualizado
- `reseller_deleted` - Revendedor excluído
- `reseller_credits_added` - Créditos adicionados
- `reseller_credits_removed` - Créditos removidos
- `reseller_login` - Login realizado
- `reseller_login_failed` - Tentativa de login falhou
- `reseller_user_created` - Usuário criado por revendedor
- `reseller_user_updated` - Usuário atualizado
- `reseller_user_deleted` - Usuário excluído

## 🎓 Exemplos de Uso

### Exemplo 1: Criar Revenda Master
```
1. Admin acessa Revenda > Novo Revendedor
2. Nome: João Silva
3. Usuário: joaosilva
4. Senha: senha123456
5. Plano: Master Bronze (250 créditos)
6. Resultado: Revenda Master criada, pode criar sub-revendas
```

### Exemplo 2: Sub-Revenda Cria Usuário
```
1. Sub-revenda faz login em /reseller_login.php
2. Acessa "Criar Usuário"
3. Nome: Cliente Teste, Usuário: cliente01
4. Crédito consumido: 1
5. Créditos disponíveis: 19 (se tinha 20)
```

### Exemplo 3: Hierarquia Completa
```
Admin
  └── Master João (250 créditos)
      ├── Usuário A (criado por João)
      ├── Usuário B (criado por João)
      └── Sub-Revenda Maria (20 créditos)
          ├── Usuário C (criado por Maria)
          └── Usuário D (criado por Maria)
```

## 🆘 Suporte e Manutenção

Para adicionar novos planos, edite a função `reseller_plans()` em `/lib/resellers.php`:

```php
function reseller_plans(): array {
    return [
        'novo_plano' => [
            'name' => 'Nome do Plano',
            'credits' => 500,
            'type' => 'reseller' // ou 'master'
        ],
        // ... outros planos
    ];
}
```

---

**Desenvolvido para VORTEX TV**  
Sistema de Revenda Hierárquico v1.0
