#!/usr/bin/env bash
# Prepara uma VPS nova com Ubuntu 24.04 para o Artzen. Rode UMA vez, como root:
#   bash preparar-servidor.sh
# Instala atualizações automáticas de segurança, firewall (SSH, 80, 443), memória de troca e o Docker.
set -euo pipefail

if [ "$(id -u)" != 0 ]; then
    echo "Rode como root (ou com sudo)." >&2
    exit 1
fi

export DEBIAN_FRONTEND=noninteractive
apt-get update
apt-get upgrade -y
apt-get install -y ca-certificates curl git ufw unattended-upgrades

# Atualizações de segurança automáticas
dpkg-reconfigure -f noninteractive unattended-upgrades

# Firewall: só SSH e web
ufw allow OpenSSH
ufw allow 80/tcp
ufw allow 443/tcp
ufw allow 443/udp
ufw --force enable

# Memória de troca de 2 GB (evita o servidor travar ao montar as imagens)
if [ -z "$(swapon --show)" ]; then
    fallocate -l 2G /swapfile
    chmod 600 /swapfile
    mkswap /swapfile
    swapon /swapfile
    echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

# Docker pelo repositório oficial (docs.docker.com/engine/install/ubuntu)
install -m 0755 -d /etc/apt/keyrings
curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
chmod a+r /etc/apt/keyrings/docker.asc
# shellcheck source=/dev/null
. /etc/os-release
echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu ${UBUNTU_CODENAME:-$VERSION_CODENAME} stable" \
    > /etc/apt/sources.list.d/docker.list
apt-get update
apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
systemctl enable --now docker

docker --version
docker compose version
echo "Servidor pronto. Próximo passo: clonar o projeto e criar o backend/.env (docs/publicar.md)."
