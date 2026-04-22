import styled from 'styled-components/macro';
import tw from 'twin.macro';

const DarkInput = styled.input`
    ${tw`w-full px-4 py-2 rounded-lg text-sm transition-all duration-200`};

    background-color: #111827;
    border: 1px solid #374151;
    color: #f9fafb;

    &:focus {
        outline: none;
        border-color: #3b82f6;
        box-shadow: 0 0 0 1px #3b82f6;
    }

    &::placeholder {
        color: #9ca3af;
    }

    &:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
`;

export default DarkInput;