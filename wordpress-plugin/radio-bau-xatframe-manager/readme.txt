=== Radio Bau XatFrame Manager ===
Contributors: radiobau
Tags: radio, xatframe, player
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 0.4.4
License: GPLv2 or later

Gestor em desenvolvimento para criação e publicação de players Radio Bau.

== Description ==

O plugin inclui criação de configurações para visitantes e utilizadores registados, edição das configurações próprias dos utilizadores registados e publicação de HTML no GitHub através de uma chamada feita pelo servidor WordPress.

Visitantes não têm histórico, recuperação nem edição. Os players registados ficam associados à conta WordPress.

== Configuração GitHub (antes de testar publicação) ==

1. Criar um Fine-grained Personal Access Token no GitHub.
2. Limitar o acesso ao repositório xatBau/radio-xatframe.
3. Conceder apenas a permissão de repositório Contents: Read and write.
4. Adicionar ao wp-config.php, antes da linha final de paragem, as constantes abaixo:

define('RBXF_GITHUB_TOKEN', 'COLOCAR_TOKEN_AQUI');
define('RBXF_GITHUB_BRANCH', 'development');

5. Em Settings > Pages no repositório, configurar GitHub Pages para publicar a partir da branch development e da pasta /(root).
6. Confirmar que o site GitHub Pages está ativo antes de testar links públicos.

Nunca colocar o token em JavaScript, HTML público, repositório Git ou campos visíveis aos utilizadores. Não enviar o token por mensagens nem o guardar no plugin.

== Installation (apenas ambiente de testes) ==

1. Colocar a pasta radio-bau-xatframe-manager em wp-content/plugins/.
2. Ativar o plugin num WordPress de testes.
3. Criar uma página e inserir o shortcode [radio_bau_xatframe_manager].
4. Configurar as constantes GitHub apenas no wp-config.php do ambiente de testes.

== Current limitations ==

* O gerador visual completo e a integração com o gerador antigo ainda não estão concluídos.
* A publicação GitHub Pages foi implementada no código, mas ainda requer configuração e teste real no repositório.
* A compatibilidade xat iframe deve ser validada no próprio chat.
* O parser Now Playing atual é básico e ainda não cobre todos os formatos AzuraCast, Icecast, SHOUTcast e APIs personalizadas.
* Ainda não existe pacote ZIP de produção nem validação funcional completa.
* Não instalar no site principal antes da conclusão dos testes de segurança e funcionamento.

== Changelog ==

= 0.4.4 =
* Corrigida a possibilidade de voltar a publicar players guardados como rascunho após uma falha de publicação.
* A pré-visualização dinâmica é aplicada apenas aos formulários de criação, evitando duplicação nos formulários de edição.
* Após publicar, são apresentados o link público e o código iframe com opção de cópia.

= 0.4.3 =
* Pré-visualização reposicionada à direita do formulário em ecrãs largos e fixa durante a deslocação; em dispositivos móveis fica abaixo do formulário.
* Pré-visualização atualiza os valores do formulário ativo.
* Rodapé Powered by Radio Bau passa a ligar ao site oficial.
* Lista de players da conta fica oculta enquanto se utiliza a modalidade sem registo.


= 0.4.2 =
* Reorganizada a entrada do gerador: o visitante escolhe primeiro entre criação gratuita sem registo ou criação com conta.
* Os formulários passam a aparecer apenas depois da escolha, mantendo o estilo visual existente.
* Adicionados atalhos separados para iniciar sessão e criar conta.


= 0.4.1 =
* Melhorada a leitura de metadados Now Playing para formatos AzuraCast, Icecast e SHOUTcast comuns.
* A leitura de fontes Icecast suporta respostas com uma ou várias fontes.


= 0.4.0 =
* O player público passa a usar o mesmo gerador HTML da publicação, respeitando logótipo, tema, cor, largura e opções de visibilidade.
* A edição de players publicados tenta publicar primeiro e só depois atualizar a configuração guardada.
* Se a publicação falhar, a configuração anterior na base de dados permanece intacta.


= 0.3.9 =
* Corrigida a consulta do ficheiro existente no GitHub para usar explicitamente a branch de publicação configurada.


= 0.3.8 =
* Adicionada pré-visualização visual nos formulários de edição dos players guardados.
* A pré-visualização acompanha as alterações de nome, logótipo, cor, fundo, largura e elementos visíveis.


= 0.3.7 =
* Adicionado campo opcional para URL do logótipo nos formulários de criação e edição.
* O logótipo é guardado na configuração e apresentado no HTML publicado.
* A pré-visualização atualiza o logótipo enquanto o utilizador escreve o URL.


= 0.3.1 =
* Corrigida a atualização de ficheiros já existentes no GitHub através do SHA do conteúdo.
* Preservado o link público durante a edição de players registados.

= 0.3.0 =
* Adicionada publicação server-side no GitHub Pages.

= 0.2.0 =
* Adicionada edição de configurações para players associados a utilizadores registados.
