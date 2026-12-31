import styled from 'styled-components/macro';
import tw from 'twin.macro';

export default styled.div<{ $hoverable?: boolean }>`
    ${tw`flex items-center overflow-hidden no-underline text-neutral-50 px-4 py-3.5 transition-colors duration-150`};
    border: 1px solid rgb(255 255 255 / 0.1);
    border-radius: 14px;
    background: linear-gradient(180deg, rgb(255 255 255 / 0.05), rgb(255 255 255 / 0.022)), rgb(var(--sp-surface, 17 17 19) / 0.62);
    -webkit-backdrop-filter: var(--blur);
    backdrop-filter: var(--blur);

    ${(props) =>
        props.$hoverable !== false &&
        `&:hover { border-color: rgb(255 255 255 / 0.25); }`};

    & .icon {
        ${tw`rounded-full w-16 flex items-center justify-center p-3`};
        background: rgb(255 255 255 / 0.1);
    }
`;
