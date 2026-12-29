import { createGlobalStyle } from 'styled-components/macro';

// Pterodactyl's stock globals load after smokepane.css and override its type, colours and scrollbars.
export default createGlobalStyle`
    form {
        margin: 0;
    }
`;
