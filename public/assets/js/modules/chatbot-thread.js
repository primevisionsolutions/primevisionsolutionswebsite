/**
 * Dessine la discussion : messages, cartes de prix et boutons. Aucun texte n'est injecté comme HTML.
 */
const WORD_DELAY = 45;

const element = (tag, className, text) => {
  const node = document.createElement(tag);
  node.className = className;
  if (text !== undefined) {
    node.textContent = text;
  }
  return node;
};

export function createThread({ host, widget, scroller, onForm }) {
  const lineTemplate = widget.querySelector('[data-bot-line]');
  const typingTemplate = widget.querySelector('[data-bot-typing]');
  let typing = null;

  const scrollDown = () => window.requestAnimationFrame(() => {
    scroller.scrollTop = scroller.scrollHeight;
  });

  const word = (text, isNew) => element('span', isNew ? 'pvbot-word is-new' : 'pvbot-word', `${text} `);

  const line = (mine, isNew) => {
    const node = lineTemplate.content.firstElementChild.cloneNode(true);
    if (mine) {
      node.classList.add('is-mine');
      node.querySelector('.pvbot-avatar').remove();
    }
    node.classList.toggle('is-new', isNew);
    host.append(node);
    return node.querySelector('.pvbot-msg');
  };

  const cards = (items, isNew) => {
    const list = element('ul', isNew ? 'pvbot-cards is-new' : 'pvbot-cards');
    items.forEach((card) => {
      const item = element('li', '');
      const price = element('div', '');
      price.append(element('b', '', card.price));
      item.append(element('span', '', card.name), price);
      list.append(item);
    });
    host.append(list);
  };

  const links = (items, isNew) => {
    const box = element('div', isNew ? 'pvbot-links is-new' : 'pvbot-links');
    items.forEach((link, index) => {
      const className = index ? 'pvbot-link is-light' : 'pvbot-link';
      const isPage = /^(\/(?!\/)|https:\/\/)/.test(link.url || '');
      const node = element(isPage ? 'a' : 'button', className, link.label);
      if (isPage) {
        node.href = link.url;
      } else {
        node.type = 'button';
        node.addEventListener('click', onForm);
      }
      box.append(node);
    });
    host.append(box);
  };

  const extras = (message, isNew) => {
    if (message.cards && message.cards.length) {
      cards(message.cards, isNew);
    }
    if (message.links && message.links.length) {
      links(message.links, isNew);
    }
  };

  return {
    scrollDown,
    /** Réaffiche un message sans animation (conversation retrouvée sur une autre page). */
    restore(message) {
      line(message.mine, false).textContent = message.text;
      extras(message, false);
    },
    add(message, animated) {
      const bubble = line(message.mine, animated);
      const words = message.text.split(' ');
      return new Promise((resolve) => {
        const finish = () => {
          extras(message, animated);
          scrollDown();
          resolve();
        };
        if (!animated || message.mine) {
          words.forEach((text) => bubble.append(word(text, animated)));
          finish();
          return;
        }
        words.forEach((text, index) => window.setTimeout(() => {
          bubble.append(word(text, true));
          scrollDown();
        }, WORD_DELAY * index));
        window.setTimeout(finish, WORD_DELAY * words.length + 150);
      });
    },
    showTyping() {
      typing = typingTemplate.content.firstElementChild.cloneNode(true);
      typing.classList.add('is-new');
      host.append(typing);
      scrollDown();
    },
    hideTyping() {
      if (typing) {
        typing.remove();
        typing = null;
      }
    },
  };
}
