FROM node:22-alpine
WORKDIR /app
COPY package.json ./
COPY mcp/ ./mcp/
COPY src/ ./src/
ENTRYPOINT ["node", "mcp/jlj-treasury-mcp.mjs"]
