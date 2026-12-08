```bash
npm install -D tailwindcss@3.4.17 @tailwindcss/forms @tailwindcss/container-queries
npx tailwindcss init
```

modifier tailwind.config.js
```js
module.exports = {
  content: ["./app/views/**/*.twig"],
  theme: {
    extend: {
      // Déplace ici les couleurs, polices, espacements, etc.
      // définis actuellement dans le template login.
    },
  },
  plugins: [
    require("@tailwindcss/forms"),
    require("@tailwindcss/container-queries"),
  ],
};
```