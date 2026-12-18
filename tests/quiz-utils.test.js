// Run with: node --test tests/
const test = require('node:test');
const assert = require('node:assert');
const { escapeHtml, cleanWord, generateQuiz, mutate } = require('../assets/quiz-utils.js');

test('escapeHtml neutralises markup from notes', () => {
  assert.strictEqual(escapeHtml('<img src=x onerror=alert(1)>'), '&lt;img src=x onerror=alert(1)&gt;');
  assert.strictEqual(escapeHtml(`"a" & 'b'`), '&quot;a&quot; &amp; &#39;b&#39;');
});

test('cleanWord keeps Arabic and Latin letters, drops punctuation', () => {
  assert.strictEqual(cleanWord('الخوارزمية،'), 'الخوارزمية');
  assert.strictEqual(cleanWord('(Python,)'), 'Python');
  assert.strictEqual(cleanWord('---'), '');
});

test('Arabic notes produce questions instead of hanging', () => {
  const facts = [
    'الذكاء الاصطناعي يحاكي القدرات الذهنية للإنسان',
    'التعلم الآلي يعتمد على البيانات لتحسين الأداء',
    'الشبكات العصبية مستوحاة من الدماغ البشري',
  ];
  const quiz = generateQuiz(facts, 5, 'mix');
  assert.ok(quiz.length > 0);
  quiz.forEach(q => assert.ok(q.question.length > 0));
});

test('generation gives up instead of looping when nothing is usable', () => {
  const unusable = ['--- ---', '!!! !!!', '... ...'];
  assert.deepStrictEqual(generateQuiz(unusable, 5, 'mcq'), []);
});

test('multiple-choice answer is always one of the options', () => {
  const facts = ['Python is interpreted', 'Java is compiled', 'SQL queries databases', 'HTML structures pages'];
  generateQuiz(facts, 20, 'mcq').forEach(q => assert.ok(q.options.includes(q.answer)));
});

test('true/false mutation changes the statement', () => {
  assert.notStrictEqual(mutate('Stacks are always LIFO'), 'Stacks are always LIFO');
  assert.strictEqual(mutate('There are 3 layers'), 'There are 4 layers');
});

test('firstQuizzableCourse picks the first course with enough chapter points', () => {
  const { firstQuizzableCourse } = require('../assets/quiz-utils.js');
  const courses = [{ id: 'a' }, { id: 'b' }, { id: 'c' }];
  const chapters = [
    { courseId: 'a', points: ['one', 'two'] },
    { courseId: 'b', points: ['x', 'y'] },
    { courseId: 'b', points: ['z'] },
    { courseId: 'c', points: ['p', 'q', 'r'] },
  ];
  assert.strictEqual(firstQuizzableCourse(courses, chapters).id, 'b'); // 3 points across two chapters
  assert.strictEqual(firstQuizzableCourse(courses, chapters, 4), null);
  assert.strictEqual(firstQuizzableCourse([], chapters), null);
  assert.strictEqual(firstQuizzableCourse(courses, null), null);
});

test('a quiz never repeats the same question text', () => {
  // Only two facts, so true/false questions collide often without de-duplication.
  const facts = ['Python is interpreted', 'Java is compiled'];
  for (let run = 0; run < 50; run++) {
    const quiz = generateQuiz(facts, 6, 'tf');
    const texts = quiz.map(q => q.question);
    assert.strictEqual(new Set(texts).size, texts.length);
  }
});

test('de-duplication still fills a quiz when enough distinct facts exist', () => {
  const facts = ['A one', 'B two', 'C three', 'D four', 'E five', 'F six'].map(f => `${f} stays true`);
  const quiz = generateQuiz(facts, 3, 'fitb');
  assert.strictEqual(quiz.length, 3);
});
