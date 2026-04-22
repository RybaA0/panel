import styled from 'styled-components/macro';
import tw from 'twin.macro';

export default styled.div<{ $hoverable?: boolean }>`
    ${tw`flex rounded no-underline items-center p-4 border transition-colors duration-150 overflow-hidden`};
    background: rgba(17, 24, 39, 0.7);
    backdrop-filter: blur(10px);
    color: #ffffff;
    border-color: rgba(255,255,255,0.08);

    ${(props) => props.$hoverable !== false && `
        &:hover {
            border-color: rgba(59, 130, 246, 0.3);
            background: rgba(17, 24, 39, 0.9);
        }
    `};

    & .icon {
        ${tw`rounded-full w-16 flex items-center justify-center p-3`};
        background: linear-gradient(135deg, #3b82f6, #8b5cf6);
    }
`;
