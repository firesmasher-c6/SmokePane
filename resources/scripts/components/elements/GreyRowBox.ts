import styled from 'styled-components/macro';
import tw from 'twin.macro';

export default styled.div<{ $hoverable?: boolean }>`
    ${tw`flex items-center overflow-hidden no-underline text-neutral-50 px-4 py-3.5 transition-colors duration-150`};
    border: 1px solid rgb(255 255 255 / 0.1);
    border-radius: 14px;
    background: linear-gradient(180deg, rgb(255 255 255 / 0.045), rgb(255 255 255 / 0.02));

    ${(props) =>
        props.$hoverable !== false &&
        `&:hover { border-color: rgb(255 255 255 / 0.25); }`};

    & .icon {
        ${tw`rounded-full w-16 flex items-center justify-center p-3`};
        background: rgb(255 255 255 / 0.1);
    }
`;
