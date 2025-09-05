-- Primeiro, vamos limpar qualquer usuário admin existente
DELETE FROM usuarios WHERE email = 'admin@escola.com';

-- Agora vamos inserir o admin com o hash correto
INSERT INTO usuarios (email, senha, tipo) VALUES 
('admin@escola.com', '$2y$10$HYk4Oq5.piIVxZBs9qXyZO6v3cX.0Ld0ZQx0Ys0ASK0kQ9bBQtk8O', 'admin');

-- Este hash corresponde à senha 'admin123' e foi gerado usando password_hash() do PHP 