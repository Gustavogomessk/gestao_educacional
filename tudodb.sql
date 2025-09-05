-- Criar o banco de dados
CREATE DATABASE IF NOT EXISTS gestao_educacional;
USE gestao_educacional;

-- Tabela de usuários
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    senha VARCHAR(255) NOT NULL,
    tipo ENUM('admin', 'professor', 'aluno') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de alunos
CREATE TABLE alunos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    nome VARCHAR(100) NOT NULL,
    cpf VARCHAR(14) UNIQUE NOT NULL,
    data_nascimento DATE NOT NULL,
    telefone VARCHAR(15),
    endereco TEXT,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- Tabela de professores
CREATE TABLE professores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    nome VARCHAR(100) NOT NULL,
    cpf VARCHAR(14) UNIQUE NOT NULL,
    data_nascimento DATE NOT NULL,
    telefone VARCHAR(15),
    formacao VARCHAR(100),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- Tabela de turmas
CREATE TABLE turmas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(50) NOT NULL,
    ano_letivo INT NOT NULL,
    periodo VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de matérias
CREATE TABLE materias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    descricao TEXT,
    carga_horaria INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Relacionamento turma-aluno
CREATE TABLE turma_aluno (
    id INT AUTO_INCREMENT PRIMARY KEY,
    turma_id INT NOT NULL,
    aluno_id INT NOT NULL,
    data_matricula DATE NOT NULL DEFAULT CURRENT_DATE,
    status ENUM('ativo', 'inativo', 'transferido') DEFAULT 'ativo',
    FOREIGN KEY (turma_id) REFERENCES turmas(id) ON DELETE CASCADE,
    FOREIGN KEY (aluno_id) REFERENCES alunos(id) ON DELETE CASCADE,
    UNIQUE KEY unique_turma_aluno (turma_id, aluno_id)
);

-- Relacionamento turma-materia
CREATE TABLE turma_materia (
    id INT AUTO_INCREMENT PRIMARY KEY,
    turma_id INT NOT NULL,
    materia_id INT NOT NULL,
    professor_id INT NOT NULL,
    FOREIGN KEY (turma_id) REFERENCES turmas(id) ON DELETE CASCADE,
    FOREIGN KEY (materia_id) REFERENCES materias(id) ON DELETE CASCADE,
    FOREIGN KEY (professor_id) REFERENCES professores(id) ON DELETE CASCADE,
    UNIQUE KEY unique_turma_materia_professor (turma_id, materia_id, professor_id)
);

-- Tabela de notas
CREATE TABLE notas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    aluno_id INT NOT NULL,
    turma_id INT NOT NULL,
    materia_id INT NOT NULL,
    valor DECIMAL(4,2) NOT NULL,
    tipo_avaliacao VARCHAR(50) NOT NULL,
    data_avaliacao DATE NOT NULL,
    bimestre INT NOT NULL,
    FOREIGN KEY (aluno_id) REFERENCES alunos(id) ON DELETE CASCADE,
    FOREIGN KEY (turma_id) REFERENCES turmas(id) ON DELETE CASCADE,
    FOREIGN KEY (materia_id) REFERENCES materias(id) ON DELETE CASCADE
);

-- Tabela de avaliações
CREATE TABLE avaliacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    turma_id INT NOT NULL,
    materia_id INT NOT NULL,
    tipo VARCHAR(50) NOT NULL,
    descricao TEXT,
    data DATE NOT NULL,
    valor_max DECIMAL(4,2) DEFAULT 10.00,
    FOREIGN KEY (turma_id) REFERENCES turmas(id) ON DELETE CASCADE,
    FOREIGN KEY (materia_id) REFERENCES materias(id) ON DELETE CASCADE
);

-- Inserção de usuários
INSERT INTO usuarios (nome, email, senha, tipo, created_at) VALUES
('Administrador', 'admin@escola.com', '$2y$10$RqkqmCxQexNmpJfoXTZDV.9IuvlNuf/j12w/dCPaK5xdFpVCmjUkm', 'admin', NOW()),
('João Silva', 'joao@email.com', '$2y$10$RqkqmCxQexNmpJfoXTZDV.9IuvlNuf/j12w/dCPaK5xdFpVCmjUkm', 'aluno', NOW()),
('Maria Souza', 'maria@email.com', '$2y$10$RqkqmCxQexNmpJfoXTZDV.9IuvlNuf/j12w/dCPaK5xdFpVCmjUkm', 'aluno', NOW()),
('Carlos Lima', 'carlos@email.com', '$2y$10$RqkqmCxQexNmpJfoXTZDV.9IuvlNuf/j12w/dCPaK5xdFpVCmjUkm', 'aluno', NOW()),
('Ana Paula', 'ana@email.com', '$2y$10$RqkqmCxQexNmpJfoXTZDV.9IuvlNuf/j12w/dCPaK5xdFpVCmjUkm', 'aluno', NOW()),
('Bruno Castro', 'bruno@email.com', '$2y$10$RqkqmCxQexNmpJfoXTZDV.9IuvlNuf/j12w/dCPaK5xdFpVCmjUkm', 'aluno', NOW()),
('Fernanda Reis', 'fernanda@email.com', '$2y$10$RqkqmCxQexNmpJfoXTZDV.9IuvlNuf/j12w/dCPaK5xdFpVCmjUkm', 'professor', NOW()),
('Diego Ramos', 'diego@email.com', '$2y$10$RqkqmCxQexNmpJfoXTZDV.9IuvlNuf/j12w/dCPaK5xdFpVCmjUkm', 'professor', NOW()),
('Luciana Alves', 'luciana@email.com', '$2y$10$RqkqmCxQexNmpJfoXTZDV.9IuvlNuf/j12w/dCPaK5xdFpVCmjUkm', 'professor', NOW()),
('Rafael Mendes', 'rafael@email.com', '$2y$10$RqkqmCxQexNmpJfoXTZDV.9IuvlNuf/j12w/dCPaK5xdFpVCmjUkm', 'professor', NOW()),
('Juliana Teixeira', 'juliana@email.com', '$2y$10$RqkqmCxQexNmpJfoXTZDV.9IuvlNuf/j12w/dCPaK5xdFpVCmjUkm', 'professor', NOW());

-- Inserção de professores
INSERT INTO professores (usuario_id, nome, cpf, data_nascimento, telefone, formacao) VALUES
(7, 'Fernanda Reis', '11111111111', '1980-05-10', '11999990001', 'Matemática'),
(8, 'Diego Ramos', '22222222222', '1975-07-22', '11999990002', 'História'),
(9, 'Luciana Alves', '33333333333', '1982-01-15', '11999990003', 'Biologia'),
(10, 'Rafael Mendes', '44444444444', '1979-09-09', '11999990004', 'Química'),
(11, 'Juliana Teixeira', '55555555555', '1985-03-03', '11999990005', 'Português');

-- Inserção de alunos
INSERT INTO alunos (usuario_id, nome, cpf, data_nascimento, telefone, endereco) VALUES
(2, 'João Silva', '66666666666', '2008-03-15', '11999991111', 'Rua A, 123'),
(3, 'Maria Souza', '77777777777', '2008-06-10', '11999992222', 'Rua B, 456'),
(4, 'Carlos Lima', '88888888888', '2008-09-25', '11999993333', 'Rua C, 789'),
(5, 'Ana Paula', '99999999999', '2008-12-01', '11999994444', 'Rua D, 101'),
(6, 'Bruno Castro', '00000000000', '2008-11-11', '11999995555', 'Rua E, 202');

-- Inserção de turmas
INSERT INTO turmas (nome, ano_letivo, periodo, created_at) VALUES
('1º Ano A', 2025, 'Manhã', NOW()),
('1º Ano B', 2025, 'Tarde', NOW()),
('2º Ano A', 2025, 'Manhã', NOW()),
('2º Ano B', 2025, 'Tarde', NOW()),
('3º Ano A', 2025, 'Manhã', NOW()),
('3º Ano B', 2025, 'Tarde', NOW()),
('1º Ano C', 2025, 'Noite', NOW()),
('2º Ano C', 2025, 'Noite', NOW()),
('3º Ano C', 2025, 'Noite', NOW()),
('4º Ano A', 2025, 'Manhã', NOW());

-- Inserção de matérias
INSERT INTO materias (nome, descricao, carga_horaria, created_at) VALUES
('Matemática', 'Estudo de números e lógica', 80, NOW()),
('Português', 'Leitura e gramática', 70, NOW()),
('História', 'História do Brasil e Geral', 60, NOW()),
('Geografia', 'Estudo do espaço e sociedades', 60, NOW()),
('Biologia', 'Estudo da vida', 80, NOW()),
('Química', 'Transformações da matéria', 80, NOW()),
('Física', 'Leis da natureza', 80, NOW()),
('Inglês', 'Língua estrangeira', 60, NOW()),
('Educação Física', 'Atividades físicas e saúde', 40, NOW()),
('Artes', 'Expressão artística', 40, NOW());

-- Inserção de notas
INSERT INTO notas (aluno_id, turma_id, materia_id, valor, tipo_avaliacao, data_avaliacao, bimestre) VALUES
(1, 1, 1, 8.5, 'Prova', '2025-03-15', 1),
(2, 1, 2, 7.0, 'Trabalho', '2025-03-20', 1),
(3, 2, 3, 6.5, 'Prova', '2025-04-01', 1),
(4, 2, 4, 9.0, 'Prova', '2025-04-05', 1),
(5, 3, 5, 7.5, 'Trabalho', '2025-04-10', 1),
(1, 1, 2, 8.0, 'Prova', '2025-05-01', 2),
(2, 1, 1, 7.8, 'Trabalho', '2025-05-05', 2),
(3, 2, 2, 6.9, 'Prova', '2025-05-08', 2),
(4, 2, 3, 8.2, 'Trabalho', '2025-05-12', 2),
(5, 3, 1, 9.0, 'Prova', '2025-05-15', 2);


-- Inserções de turma_materia: liga turmas, matérias e professores
INSERT INTO turma_materia (turma_id, materia_id, professor_id) VALUES
(1, 1, 1), -- 1º Ano A - Matemática - Fernanda Reis
(1, 2, 5), -- 1º Ano A - Português - Juliana Teixeira
(1, 3, 2), -- 1º Ano A - História - Diego Ramos
(2, 1, 1), -- 1º Ano B - Matemática - Fernanda Reis
(2, 2, 5), -- 1º Ano B - Português - Juliana Teixeira
(2, 3, 2), -- 1º Ano B - História - Diego Ramos
(3, 4, 2), -- 2º Ano A - Geografia - Diego Ramos
(3, 5, 3), -- 2º Ano A - Biologia - Luciana Alves
(4, 6, 4), -- 2º Ano B - Química - Rafael Mendes
(5, 1, 1); -- 3º Ano A - Matemática - Fernanda Reis

-- Inserções de turma_aluno: vínculo de alunos com turmas
INSERT INTO turma_aluno (turma_id, aluno_id, data_matricula, status) VALUES
(1, 1, '2025-02-05', 'ativo'), -- João Silva na 1º Ano A
(1, 2, '2025-02-06', 'ativo'), -- Maria Souza na 1º Ano A
(2, 3, '2025-02-07', 'ativo'), -- Carlos Lima na 1º Ano B
(3, 4, '2025-02-08', 'ativo'), -- Ana Paula na 2º Ano A
(4, 5, '2025-02-09', 'ativo'); -- Bruno Castro na 2º Ano B

-- Inserções de avaliações: provas e trabalhos por turma e matéria
INSERT INTO avaliacoes (turma_id, materia_id, tipo, descricao, data, valor_max) VALUES
(1, 1, 'prova', 'Prova de Matemática - 1º Bimestre', '2025-03-15', 10.00),
(1, 2, 'trabalho', 'Trabalho de Português - Análise Literária', '2025-03-20', 10.00),
(2, 1, 'prova', 'Prova de Matemática - Álgebra', '2025-03-18', 10.00),
(2, 3, 'prova', 'Prova de História - Idade Média', '2025-03-22', 10.00),
(3, 4, 'trabalho', 'Trabalho de Geografia - Mapas e Territórios', '2025-04-01', 10.00),
(3, 5, 'prova', 'Prova de Biologia - Genética', '2025-04-05', 10.00),
(4, 6, 'prova', 'Prova de Química - Ligações Químicas', '2025-04-10', 10.00),
(5, 1, 'trabalho', 'Projeto de Matemática - Estatística na prática', '2025-04-12', 10.00),
(1, 1, 'prova', 'Revisão Final de Matemática', '2025-06-10', 10.00),
(2, 2, 'trabalho', 'Análise de texto contemporâneo', '2025-05-25', 10.00);
