/**
 * @format
 */

import React from 'react';
import ReactTestRenderer from 'react-test-renderer';
import App from '../App';

test('renders correctly', async () => {
  let app: ReactTestRenderer.ReactTestRenderer | undefined;

  await ReactTestRenderer.act(async () => {
    app = ReactTestRenderer.create(<App />);
    await Promise.resolve();
    await Promise.resolve();
  });

  if (!app) {
    throw new Error('Aplikasi tidak dirender.');
  }

  expect(app.toJSON()).not.toBeNull();
});
