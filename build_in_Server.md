cd ~/domains/first-link-logistics.com/public_html/Sahl_Space

git pull origin main

export NVM_DIR="$HOME/.nvm"
. "$NVM_DIR/nvm.sh"

cd frontend

npm install

RAYON_NUM_THREADS=1 VITE_API_URL=https://sahl-space-backend.first-link-logistics.com npm run build

cp -a dist/. ~/domains/sahl-space.com/public_html/